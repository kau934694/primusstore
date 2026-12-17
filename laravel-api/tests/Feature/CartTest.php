<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Sku;
use App\Models\User;
use App\Models\Voucher;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    private function userToken(): array
    {
        $user = User::create([
            'name' => 'Buyer', 'email' => 'buyer@test.com',
            'password_hash' => Hash::make('pass1234', ['rounds' => 4]),
            'role' => 'customer', 'status' => 'active',
        ]);
        return [$user, $user->createToken('web')->plainTextToken];
    }

    private function makeSku(int $stock = 10, int $price = 100000, int $weight = 200): Sku
    {
        $cat = Category::create(['name' => 'Cat'.rand(1,9999), 'is_active' => true]);
        $p = Product::create(['name'=>'P'.rand(1,9999),'description'=>'d','category_id'=>$cat->id,'price'=>$price,'weight_grams'=>$weight,'status'=>'active','is_active'=>true]);
        \DB::table('product_images')->insert(['product_id'=>$p->id,'url'=>'/x.jpg','is_primary'=>1,'sort_order'=>0,'created_at'=>now()]);
        $v = ProductVariant::create(['product_id'=>$p->id,'name'=>'V','price'=>$price,'status'=>'active','is_active'=>true]);
        return Sku::create(['code'=>'SKU'.rand(1,999999),'product_id'=>$p->id,'variant_id'=>$v->id,'stock_qty'=>$stock,'is_active'=>true]);
    }

    public function test_add_update_remove_cart_item_and_stock_limit(): void
    {
        [$user, $token] = $this->userToken();
        $sku = $this->makeSku(3);

        $add = $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/v1/cart/items', ['sku_id' => $sku->id, 'qty' => 2]);
        $add->assertStatus(201);

        // exceed stock
        $over = $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/v1/cart/items', ['sku_id' => $sku->id, 'qty' => 2]); // total 4 > 3
        $over->assertStatus(409)->assertJsonPath('error.code', 'STOCK_INSUFFICIENT');

        // update
        $upd = $this->withHeader('Authorization', "Bearer $token")
            ->patchJson("/api/v1/cart/items/{$sku->id}", ['qty' => 3]);
        $upd->assertStatus(200);

        // show
        $show = $this->withHeader('Authorization', "Bearer $token")->getJson('/api/v1/cart');
        $show->assertStatus(200)->assertJsonPath('data.subtotal', 300000);

        // remove
        $del = $this->withHeader('Authorization', "Bearer $token")
            ->deleteJson("/api/v1/cart/items/{$sku->id}");
        $del->assertStatus(200);
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_cart_summary_with_shipping_and_voucher(): void
    {
        [$user, $token] = $this->userToken();
        $sku = $this->makeSku(10, 100000, 500); // 100k, 500g
        $zone = Zone::create(['name'=>'Z1','base_rate'=>10000,'per_gram_rate'=>2,'is_cod_area'=>false,'is_active'=>true]);
        $addr = Address::create(['user_id'=>$user->id,'recipient_name'=>'B','contact_phone'=>'0','address'=>'A','city'=>'C','zone_id'=>$zone->id,'is_default'=>true,'is_active'=>true]);

        $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/v1/cart/items', ['sku_id' => $sku->id, 'qty' => 2])->assertStatus(201);

        Voucher::create([
            'code'=>'HEMAT10','type'=>'percentage','value'=>10,'min_purchase'=>0,'min_items'=>1,
            'usage_limit'=>100,'used_count'=>0,'valid_from'=>'2020-01-01','valid_until'=>'2030-12-31','is_active'=>true,
        ]);

        $show = $this->withHeader('Authorization', "Bearer $token")
            ->getJson('/api/v1/cart?address_id='.$addr->id.'&voucher_code=HEMAT10');
        $show->assertStatus(200);
        // subtotal 200000, shipping 10000 + (2*1000g)=12000? weight per item 500g*2=1000g => 10000 + 2*1000 = 12000
        $show->assertJsonPath('data.subtotal', 200000);
        $show->assertJsonPath('data.shipping_cost', 12000);
        $show->assertJsonPath('data.discount', 20000); // 10%
        $show->assertJsonPath('data.total', 192000);
    }

    public function test_apply_voucher_rejects_invalid(): void
    {
        [$user, $token] = $this->userToken();
        $sku = $this->makeSku(10, 50000, 100);
        $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/v1/cart/items', ['sku_id' => $sku->id, 'qty' => 1])->assertStatus(201);

        Voucher::create([
            'code'=>'MIN200','type'=>'fixed','value'=>10000,'min_purchase'=>200000,'min_items'=>1,
            'usage_limit'=>100,'used_count'=>0,'valid_from'=>'2020-01-01','valid_until'=>'2030-12-31','is_active'=>true,
        ]);

        $res = $this->withHeader('Authorization', "Bearer $token")
            ->postJson('/api/v1/cart/apply-voucher', ['code' => 'MIN200']);
        $res->assertStatus(422)->assertJsonPath('error.code', 'VOUCHER_INVALID');
    }
}
