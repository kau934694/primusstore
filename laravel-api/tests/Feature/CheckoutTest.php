<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Sku;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function buyer(): array
    {
        $user = User::create([
            'name' => 'Buyer', 'email' => 'buyer@test.com',
            'password_hash' => Hash::make('pass1234', ['rounds' => 4]),
            'role' => 'customer', 'status' => 'active',
        ]);
        $zone = Zone::create(['name'=>'Z','base_rate'=>10000,'per_gram_rate'=>0,'is_cod_area'=>true,'is_active'=>true]);
        $addr = Address::create(['user_id'=>$user->id,'recipient_name'=>'B','contact_phone'=>'08','address'=>'Jl','city'=>'C','zone_id'=>$zone->id,'is_default'=>true,'is_active'=>true]);
        return [$user, $user->createToken('web')->plainTextToken, $addr];
    }

    private function makeSku(int $stock = 5, int $price = 100000): Sku
    {
        $cat = Category::create(['name'=>'Cat'.rand(1,99999),'is_active'=>true]);
        $p = Product::create(['name'=>'P'.rand(1,99999),'description'=>'d','category_id'=>$cat->id,'price'=>$price,'weight_grams'=>100,'status'=>'active','is_active'=>true]);
        \DB::table('product_images')->insert(['product_id'=>$p->id,'url'=>'/x.jpg','is_primary'=>1,'sort_order'=>0,'created_at'=>now()]);
        $v = ProductVariant::create(['product_id'=>$p->id,'name'=>'V','price'=>$price,'status'=>'active','is_active'=>true]);
        return Sku::create(['code'=>'S'.rand(1,999999),'product_id'=>$p->id,'variant_id'=>$v->id,'stock_qty'=>$stock,'is_active'=>true]);
    }

    public function test_checkout_creates_order_and_decrements_stock(): void
    {
        [$user, $token, $addr] = $this->buyer();
        $sku = $this->makeSku(5, 100000);

        $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/v1/cart/items', ['sku_id'=>$sku->id,'qty'=>2])->assertStatus(201);

        $res = $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/v1/checkout', ['address_id'=>$addr->id,'payment_method'=>'qris']);

        $res->assertStatus(201)
            ->assertJsonPath('data.order.status', 'new')
            ->assertJsonPath('data.payment.status', 'pending')
            ->assertJsonPath('data.payment.method', 'qris')
            ->assertJsonPath('data.shipment.status', 'ready');

        $this->assertDatabaseHas('orders', ['user_id'=>$user->id,'status'=>'new','subtotal'=>200000,'shipping_cost'=>10000,'total'=>210000]);
        $this->assertDatabaseHas('payments', ['status'=>'pending','method'=>'qris']);
        $this->assertDatabaseHas('shipments', ['status'=>'ready']);
        $this->assertSame(3, (int) $sku->fresh()->stock_qty);
        $this->assertDatabaseHas('carts', ['user_id'=>$user->id,'status'=>'converted']);
    }

    public function test_checkout_rejects_insufficient_stock(): void
    {
        [$user, $token, $addr] = $this->buyer();
        $sku = $this->makeSku(1, 100000);

        $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/v1/cart/items', ['sku_id'=>$sku->id,'qty'=>1])->assertStatus(201);

        // stok diubah setelah masuk cart (simulasi race/kehabisan)
        $sku->update(['stock_qty' => 0]);

        $res = $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/v1/checkout', ['address_id'=>$addr->id,'payment_method'=>'qris']);

        $res->assertStatus(409)->assertJsonPath('error.code', 'STOCK_INSUFFICIENT');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_cancel_before_processing_restores_stock(): void
    {
        [$user, $token, $addr] = $this->buyer();
        $sku = $this->makeSku(5, 100000);

        $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/v1/cart/items', ['sku_id'=>$sku->id,'qty'=>2])->assertStatus(201);
        $orderNo = $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/v1/checkout', ['address_id'=>$addr->id,'payment_method'=>'transfer'])
            ->json('data.order.order_no');

        $this->assertSame(3, (int) $sku->fresh()->stock_qty);

        $cancel = $this->withHeader('Authorization', "Bearer $token")
            ->postJson("/api/v1/orders/{$orderNo}/cancel", ['reason'=>'pelanggan']);
        $cancel->assertStatus(200)->assertJsonPath('data.status', 'cancelled');

        $this->assertSame(5, (int) $sku->fresh()->stock_qty);
        $this->assertDatabaseHas('payments', ['status'=>'cancelled']);
    }

    public function test_checkout_race_two_buyers_one_stock(): void
    {
        // 2 buyer punya item di cart, stok tinggal 1. Checkout pertama sukses, kedua 409.
        // Cart add sengaja di-bypass (insert langsung) untuk mensimulasikan kondisi race:
        // keduanya sudah "pegang" item sebelum stok habis.
        $zone = Zone::create(['name'=>'Z','base_rate'=>0,'per_gram_rate'=>0,'is_cod_area'=>true,'is_active'=>true]);
        $sku = $this->makeSku(1, 100000);

        $makeBuyer = function (string $email) use ($zone, $sku) {
            $u = User::create(['name'=>'B','email'=>$email,'password_hash'=>Hash::make('pass1234',['rounds'=>4]),'role'=>'customer','status'=>'active']);
            $addr = Address::create(['user_id'=>$u->id,'recipient_name'=>'B','contact_phone'=>'08','address'=>'Jl','city'=>'C','zone_id'=>$zone->id,'is_default'=>true,'is_active'=>true]);
            $token = $u->createToken('web')->plainTextToken;
            $cart = \App\Models\Cart::create(['user_id'=>$u->id,'status'=>'active']);
            \App\Models\CartItem::create(['cart_id'=>$cart->id,'sku_id'=>$sku->id,'qty'=>1]);
            return [$u, $token, $addr];
        };

        [$u1, $t1, $a1] = $makeBuyer('b1@test.com');
        [$u2, $t2, $a2] = $makeBuyer('b2@test.com');

        $r1 = $this->actingAs($u1)
            ->postJson('/api/v1/checkout', ['address_id'=>$a1->id,'payment_method'=>'qris']);
        $this->app['auth']->forgetGuards();
        $r2 = $this->actingAs($u2)
            ->postJson('/api/v1/checkout', ['address_id'=>$a2->id,'payment_method'=>'qris']);

        $codes = [$r1->status(), $r2->status()];
        sort($codes);
        $this->assertSame([201, 409], $codes);
        $this->assertSame(0, (int) $sku->fresh()->stock_qty);
        $this->assertDatabaseCount('orders', 1);
    }
}
