<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Sku;
use App\Models\Tag;
use App\Models\User;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    private function adminToken(): string
    {
        $admin = User::create([
            'name' => 'Admin', 'email' => 'admin@test.com',
            'password_hash' => Hash::make('admin123', ['rounds' => 4]),
            'role' => 'admin', 'status' => 'active',
        ]);
        return $admin->createToken('web')->plainTextToken;
    }

    private function seedCategory(): Category
    {
        return Category::create(['name' => 'Speedcube', 'parent_id' => null, 'is_active' => true]);
    }

    private function productPayload(int $categoryId, array $overrides = []): array
    {
        return array_merge([
            'name' => 'Rubik 3x3',
            'description' => 'Cube',
            'category_id' => $categoryId,
            'price' => 150000,
            'weight_grams' => 90,
            'images' => [
                ['url' => '/storage/p/a.jpg', 'is_primary' => true, 'sort_order' => 0],
            ],
        ], $overrides);
    }

    public function test_admin_can_create_product_with_image(): void
    {
        $token = $this->adminToken();
        $cat = $this->seedCategory();

        $res = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/admin/products', $this->productPayload($cat->id));

        $res->assertStatus(201)
            ->assertJsonPath('data.name', 'Rubik 3x3')
            ->assertJsonPath('data.price', 150000);
        $this->assertDatabaseHas('products', ['name' => 'Rubik 3x3', 'price' => 150000]);
        $this->assertDatabaseCount('product_images', 1);
    }

    public function test_admin_can_upload_product_image(): void
    {
        Storage::fake('public');
        $token = $this->adminToken();

        $res = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/admin/products/images', [
                'image' => UploadedFile::fake()->image('cube.jpg', 80, 80),
            ]);

        $res->assertCreated()->assertJsonStructure(['data' => ['url']]);
        $url = $res->json('data.url');
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $url));
    }

    public function test_product_list_filters_by_name_and_sku(): void
    {
        $token = $this->adminToken();
        $cat = $this->seedCategory();
        $product = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/admin/products', $this->productPayload($cat->id, ['name' => 'Megaminx']))
            ->json('data');
        $variant = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/admin/products/{$product['id']}/variants", ['name' => 'Standar', 'price' => 150000])
            ->json('data');
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/admin/products/{$product['id']}/skus", [
                'code' => 'MEGA-STD-01', 'variant_id' => $variant['id'], 'stock_qty' => 7,
            ])->assertCreated();

        $this->getJson('/api/v1/products?q=Megaminx')
            ->assertOk()
            ->assertJsonPath('meta.pagination.total', 1)
            ->assertJsonPath('data.0.name', 'Megaminx');
        $this->getJson('/api/v1/products?q=MEGA-STD-01')
            ->assertOk()
            ->assertJsonPath('meta.pagination.total', 1);
        $this->getJson('/api/v1/products?q=missing')
            ->assertOk()
            ->assertJsonPath('meta.pagination.total', 0);
    }

    public function test_product_requires_at_least_one_image(): void
    {
        $token = $this->adminToken();
        $cat = $this->seedCategory();

        $res = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/admin/products', $this->productPayload($cat->id, ['images' => []]));

        $res->assertStatus(422);
    }

    public function test_product_price_must_be_integer(): void
    {
        $token = $this->adminToken();
        $cat = $this->seedCategory();

        $res = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/admin/products', $this->productPayload($cat->id, ['price' => 150000.5]));

        $res->assertStatus(422);
    }

    public function test_show_product_returns_variants_and_skus(): void
    {
        $token = $this->adminToken();
        $cat = $this->seedCategory();
        $p = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/admin/products', $this->productPayload($cat->id))
            ->json('data');

        // create variant + sku
        $v = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/admin/products/{$p['id']}/variants", [
                'name' => 'Standard', 'price' => 150000,
            ])->json('data');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/admin/products/{$p['id']}/skus", [
                'code' => 'RC3-STD', 'variant_id' => $v['id'], 'stock_qty' => 10,
            ])->assertStatus(201);

        $show = $this->getJson("/api/v1/products/{$p['id']}");
        $show->assertStatus(200)
            ->assertJsonPath('data.id', $p['id'])
            ->assertJsonCount(1, 'data.variants')
            ->assertJsonCount(1, 'data.variants.0.skus')
            ->assertJsonPath('data.variants.0.skus.0.stock_qty', 10);
    }

    public function test_inactive_product_returns_404(): void
    {
        $token = $this->adminToken();
        $cat = $this->seedCategory();
        $p = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/admin/products', $this->productPayload($cat->id))
            ->json('data');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->patchJson("/api/v1/admin/products/{$p['id']}", ['is_active' => false])
            ->assertStatus(200);

        $this->getJson("/api/v1/products/{$p['id']}")->assertStatus(404);
    }

    public function test_category_max_2_levels(): void
    {
        $token = $this->adminToken();
        $root = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/admin/categories', ['name' => 'Root'])
            ->json('data');
        $child = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/admin/categories', ['name' => 'Child', 'parent_id' => $root['id']]);
        $child->assertStatus(201);

        $grand = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/admin/categories', ['name' => 'Grand', 'parent_id' => $child->json('data.id')]);
        $grand->assertStatus(422)->assertJsonPath('error.code', 'CATEGORY_DEPTH_EXCEEDED');
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $token = $this->adminToken();
        $cat = $this->seedCategory();
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/admin/products', $this->productPayload($cat->id));

        $res = $this->withHeader('Authorization', 'Bearer '.$token)
            ->deleteJson("/api/v1/admin/categories/{$cat->id}");
        $res->assertStatus(409)->assertJsonPath('error.code', 'CATEGORY_HAS_PRODUCTS');
    }

    public function test_sku_code_unique_and_delete_blocked_when_ordered(): void
    {
        $token = $this->adminToken();
        $cat = $this->seedCategory();
        $p = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/admin/products', $this->productPayload($cat->id))->json('data');
        $v = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/admin/products/{$p['id']}/variants", ['name' => 'V1', 'price' => 100000])->json('data');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/admin/products/{$p['id']}/skus", [
                'code' => 'SKU-1', 'variant_id' => $v['id'], 'stock_qty' => 5,
            ])->assertStatus(201);

        // duplicate code
        $dup = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/admin/products/{$p['id']}/skus", [
                'code' => 'SKU-1', 'variant_id' => $v['id'], 'stock_qty' => 5,
            ]);
        $dup->assertStatus(422);

        // simulate ordered SKU -> cannot delete
        $sku = Sku::where('code', 'SKU-1')->first();
        // create minimal order row to reference
        $user = User::create(['name'=>'U','email'=>'u@test.com','password_hash'=>Hash::make('pass1234',['rounds'=>4]),'role'=>'customer','status'=>'active']);
        $zone = \Illuminate\Support\Facades\DB::table('zones')->insertGetId(['name'=>'Z','base_rate'=>0,'per_gram_rate'=>0,'is_cod_area'=>1,'is_active'=>1,'created_at'=>now(),'updated_at'=>now()]);
        $addr = \Illuminate\Support\Facades\DB::table('addresses')->insertGetId(['user_id'=>$user->id,'recipient_name'=>'U','contact_phone'=>'0','address'=>'A','city'=>'C','zone_id'=>$zone,'is_default'=>1,'is_active'=>1,'created_at'=>now(),'updated_at'=>now()]);
        $orderId = \Illuminate\Support\Facades\DB::table('orders')->insertGetId([
            'order_no'=>'PS-TEST-0001','user_id'=>$user->id,'address_id'=>$addr,'zone_id'=>$zone,
            'subtotal'=>100000,'shipping_cost'=>0,'discount'=>0,'total'=>100000,'status'=>'new','is_active'=>1,'created_at'=>now(),'updated_at'=>now(),
        ]);
        \Illuminate\Support\Facades\DB::table('order_items')->insert([
            'order_id'=>$orderId,'sku_id'=>$sku->id,'qty'=>1,'unit_price'=>100000,'subtotal'=>100000,
        ]);

        $del = $this->withHeader('Authorization', 'Bearer '.$token)
            ->deleteJson("/api/v1/admin/products/{$p['id']}/skus/{$sku->id}");
        $del->assertStatus(409)->assertJsonPath('error.code', 'SKU_HAS_ORDERS');
    }

    public function test_product_delete_blocked_when_ordered(): void
    {
        $token = $this->adminToken();
        $cat = $this->seedCategory();
        $p = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/admin/products', $this->productPayload($cat->id))->json('data');
        $v = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/admin/products/{$p['id']}/variants", ['name' => 'V1', 'price' => 100000])->json('data');
        $skuRes = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/admin/products/{$p['id']}/skus", [
                'code' => 'SKU-DEL', 'variant_id' => $v['id'], 'stock_qty' => 5,
            ])->json('data');

        $user = User::create(['name'=>'U2','email'=>'u2@test.com','password_hash'=>Hash::make('pass1234',['rounds'=>4]),'role'=>'customer','status'=>'active']);
        $zone = \Illuminate\Support\Facades\DB::table('zones')->insertGetId(['name'=>'Z2','base_rate'=>0,'per_gram_rate'=>0,'is_cod_area'=>1,'is_active'=>1,'created_at'=>now(),'updated_at'=>now()]);
        $addr = \Illuminate\Support\Facades\DB::table('addresses')->insertGetId(['user_id'=>$user->id,'recipient_name'=>'U','contact_phone'=>'0','address'=>'A','city'=>'C','zone_id'=>$zone,'is_default'=>1,'is_active'=>1,'created_at'=>now(),'updated_at'=>now()]);
        $orderId = \Illuminate\Support\Facades\DB::table('orders')->insertGetId([
            'order_no'=>'PS-TEST-0002','user_id'=>$user->id,'address_id'=>$addr,'zone_id'=>$zone,
            'subtotal'=>100000,'shipping_cost'=>0,'discount'=>0,'total'=>100000,'status'=>'new','is_active'=>1,'created_at'=>now(),'updated_at'=>now(),
        ]);
        \Illuminate\Support\Facades\DB::table('order_items')->insert([
            'order_id'=>$orderId,'sku_id'=>$skuRes['id'],'qty'=>1,'unit_price'=>100000,'subtotal'=>100000,
        ]);

        $del = $this->withHeader('Authorization', 'Bearer '.$token)
            ->deleteJson("/api/v1/admin/products/{$p['id']}");
        $del->assertStatus(409)->assertJsonPath('error.code', 'PRODUCT_HAS_ORDERS');
    }
}
