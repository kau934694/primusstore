<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('products')->insert([
            ['id' => 1, 'name' => 'Rubik Cube 3x3 Standard', 'description' => 'Speedcube 3x3 entry, stiker-ready, cocok pemula.', 'category_id' => 5, 'price' => 150000, 'weight_grams' => 90, 'status' => 'active'],
            ['id' => 2, 'name' => 'Burr Wood 6-piece', 'description' => 'Puzzle kayu 6 batang, tingkat kesulitan medium.', 'category_id' => 2, 'price' => 220000, 'weight_grams' => 320, 'status' => 'active'],
            ['id' => 3, 'name' => 'Gear Puzzle Set', 'description' => 'Set gear mekanik 12 pcs, sains & motorik.', 'category_id' => 3, 'price' => 350000, 'weight_grams' => 450, 'status' => 'active'],
            ['id' => 4, 'name' => 'Pocket Cube 2x2 Mini', 'description' => 'Cube saku 2x2, ringan untuk latihan.', 'category_id' => 4, 'price' => 90000, 'weight_grams' => 45, 'status' => 'active'],
        ]);

        DB::table('product_images')->insert([
            ['id' => 1, 'product_id' => 1, 'url' => '/storage/products/rubik3x3-a.jpg', 'is_primary' => true, 'sort_order' => 1],
            ['id' => 2, 'product_id' => 1, 'url' => '/storage/products/rubik3x3-b.jpg', 'is_primary' => false, 'sort_order' => 2],
            ['id' => 3, 'product_id' => 2, 'url' => '/storage/products/burr6-a.jpg', 'is_primary' => true, 'sort_order' => 1],
            ['id' => 4, 'product_id' => 3, 'url' => '/storage/products/gear12-a.jpg', 'is_primary' => true, 'sort_order' => 1],
            ['id' => 5, 'product_id' => 4, 'url' => '/storage/products/pocket2x2-a.jpg', 'is_primary' => true, 'sort_order' => 1],
        ]);
    }
}
