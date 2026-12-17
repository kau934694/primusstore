<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Sku;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SearchTest extends TestCase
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

    private function makeProduct(string $name, int $price, int $categoryId, int $stock = 10, array $tagNames = []): Product
    {
        $p = Product::create([
            'name' => $name, 'description' => $name.' desc', 'category_id' => $categoryId,
            'price' => $price, 'weight_grams' => 100, 'status' => 'active', 'is_active' => true,
        ]);
        \DB::table('product_images')->insert(['product_id'=>$p->id,'url'=>'/x.jpg','is_primary'=>1,'sort_order'=>0,'created_at'=>now()]);
        $v = ProductVariant::create(['product_id'=>$p->id,'name'=>'Default','price'=>$price,'status'=>'active','is_active'=>true]);
        foreach ($tagNames as $type => $tagName) {
            $tag = Tag::firstOrCreate(['type'=>$type,'name'=>$tagName], ['is_active'=>true]);
            $v->tags()->attach($tag->id);
        }
        Sku::create(['code'=>'SKU-'.$p->id,'product_id'=>$p->id,'variant_id'=>$v->id,'stock_qty'=>$stock,'is_active'=>true]);
        return $p;
    }

    public function test_search_by_keyword_and_pagination_default(): void
    {
        $cat = Category::create(['name'=>'Cube','is_active'=>true]);
        $this->makeProduct('Rubik 3x3 Speed', 150000, $cat->id);
        $this->makeProduct('Burr Puzzle Kayu', 220000, $cat->id);

        $res = $this->getJson('/api/v1/products/search?q=Rubik');
        $res->assertStatus(200)
            ->assertJsonPath('meta.pagination.per_page', 24)
            ->assertJsonCount(1, 'data');
        $this->assertStringContainsString('Rubik', $res->json('data.0.name'));
    }

    public function test_search_filters_category_price_stock(): void
    {
        $catA = Category::create(['name'=>'A','is_active'=>true]);
        $catB = Category::create(['name'=>'B','is_active'=>true]);
        $this->makeProduct('Murah Ada', 50000, $catA->id, 5);
        $this->makeProduct('Mahal Ada', 300000, $catA->id, 5);
        $this->makeProduct('Murah Habis', 50000, $catA->id, 0);
        $this->makeProduct('Murah Beda Kategori', 50000, $catB->id, 5);

        $res = $this->getJson('/api/v1/products/search?category='.$catA->id.'&min_price=10000&max_price=100000&in_stock=1');
        $res->assertStatus(200)->assertJsonCount(1, 'data');
        $this->assertSame('Murah Ada', $res->json('data.0.name'));
    }

    public function test_search_filter_by_difficulty_and_material(): void
    {
        $cat = Category::create(['name'=>'Cube','is_active'=>true]);
        $this->makeProduct('Cube Expert Kayu', 100000, $cat->id, 5, ['difficulty' => 'Expert', 'material' => 'Kayu']);
        $this->makeProduct('Cube Easy Plastik', 100000, $cat->id, 5, ['difficulty' => 'Easy', 'material' => 'Plastik']);

        $res = $this->getJson('/api/v1/products/search?difficulty=Expert&material=Kayu');
        $res->assertStatus(200)->assertJsonCount(1, 'data');
        $this->assertSame('Cube Expert Kayu', $res->json('data.0.name'));
    }
}
