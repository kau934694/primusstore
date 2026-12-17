<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Sku;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): array
    {
        $admin = User::create([
            'name' => 'Admin', 'email' => 'admin@dashboard.test',
            'password_hash' => Hash::make('pass1234', ['rounds' => 4]),
            'role' => 'admin', 'status' => 'active',
        ]);

        return [$admin, $admin->createToken('web')->plainTextToken];
    }

    public function test_dashboard_hanya_admin(): void
    {
        $this->getJson('/api/v1/admin/dashboard')->assertStatus(401);

        [$admin, $token] = $this->admin();
        $this->withHeader('Authorization', "Bearer $token")
            ->getJson('/api/v1/admin/dashboard')
            ->assertStatus(200)
            ->assertJsonPath('data.kpi.revenue', 0)
            ->assertJsonPath('data.kpi.openTickets', 0)
            ->assertJsonPath('data.trend', []);

        $buyer = User::create([
            'name' => 'Buyer', 'email' => 'buyer@dashboard.test',
            'password_hash' => Hash::make('pass1234', ['rounds' => 4]),
            'role' => 'customer', 'status' => 'active',
        ]);
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$buyer->createToken('web')->plainTextToken)
            ->getJson('/api/v1/admin/dashboard')
            ->assertStatus(403);
    }

    public function test_dashboard_memakai_data_order_nyata(): void
    {
        [, $token] = $this->admin();
        $buyer = User::create([
            'name' => 'Buyer', 'email' => 'buyer2@dashboard.test',
            'password_hash' => Hash::make('pass1234', ['rounds' => 4]),
            'role' => 'customer', 'status' => 'active',
        ]);
        $zone = Zone::create(['name' => 'Z', 'base_rate' => 10000, 'per_gram_rate' => 0, 'is_cod_area' => true, 'is_active' => true]);
        $address = Address::create([
            'user_id' => $buyer->id, 'recipient_name' => 'B', 'contact_phone' => '08',
            'address' => 'Jl', 'city' => 'C', 'zone_id' => $zone->id,
            'is_default' => true, 'is_active' => true,
        ]);
        $category = Category::create(['name' => 'Cat'.rand(1, 99999), 'is_active' => true]);
        $product = Product::create([
            'name' => 'Cube Uji', 'description' => 'd', 'category_id' => $category->id,
            'price' => 140000, 'weight_grams' => 100, 'status' => 'active', 'is_active' => true,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id, 'name' => 'V', 'price' => 140000,
            'status' => 'active', 'is_active' => true,
        ]);
        $sku = Sku::create([
            'code' => 'SKU'.rand(1, 99999), 'product_id' => $product->id,
            'variant_id' => $variant->id, 'stock_qty' => 2, 'hpp' => 100000, 'is_active' => true,
        ]);

        $order = Order::create([
            'order_no' => 'PS-TEST-0001', 'user_id' => $buyer->id, 'address_id' => $address->id,
            'zone_id' => $zone->id, 'subtotal' => 140000, 'shipping_cost' => 10000,
            'discount' => 0, 'total' => 150000, 'status' => 'delivered',
            'paid_at' => now(), 'ready_at' => now(),
        ]);
        DB::table('payments')->insert([
            'order_id' => $order->id, 'method' => 'qris', 'status' => 'paid', 'paid_at' => now(),
        ]);
        DB::table('order_items')->insert([
            'order_id' => $order->id, 'sku_id' => $sku->id, 'qty' => 1,
            'unit_price' => 140000, 'subtotal' => 140000,
        ]);
        DB::table('cs_tickets')->insert([
            'user_id' => $buyer->id, 'subject' => 'Tanya stok', 'body' => 'Ada stok?',
            'status' => 'open',
        ]);

        $this->withHeader('Authorization', "Bearer $token")
            ->getJson('/api/v1/admin/dashboard?period=all')
            ->assertStatus(200)
            ->assertJsonPath('data.kpi.revenue', 150000)
            ->assertJsonPath('data.kpi.margin', 40000)
            ->assertJsonPath('data.kpi.newOrders', 0)
            ->assertJsonPath('data.kpi.openTickets', 1)
            ->assertJsonPath('data.statuses.4.status', 'delivered')
            ->assertJsonPath('data.statuses.4.count', 1)
            ->assertJsonPath('data.topProducts.0.name', 'Cube Uji')
            ->assertJsonPath('data.topProducts.0.units', 1)
            ->assertJsonPath('data.lowStock.0.code', $sku->code);
    }
}
