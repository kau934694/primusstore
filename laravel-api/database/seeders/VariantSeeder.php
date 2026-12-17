<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VariantSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('product_variants')->insert([
            ['id' => 1, 'product_id' => 1, 'name' => 'Standard-Easy', 'price' => 150000, 'status' => 'active'],
            ['id' => 2, 'product_id' => 1, 'name' => 'Pro-Medium', 'price' => 180000, 'status' => 'active'],
            ['id' => 3, 'product_id' => 2, 'name' => 'Standard-Medium', 'price' => 220000, 'status' => 'active'],
            ['id' => 4, 'product_id' => 2, 'name' => 'Deluxe-Expert', 'price' => 260000, 'status' => 'active'],
            ['id' => 5, 'product_id' => 3, 'name' => 'Set-12pc', 'price' => 350000, 'status' => 'active'],
            ['id' => 6, 'product_id' => 4, 'name' => 'Mini-Easy', 'price' => 90000, 'status' => 'active'],
        ]);

        DB::table('variant_tags')->insert([
            ['variant_id' => 1, 'tag_id' => 2],
            ['variant_id' => 1, 'tag_id' => 4],
            ['variant_id' => 2, 'tag_id' => 2],
            ['variant_id' => 2, 'tag_id' => 5],
            ['variant_id' => 3, 'tag_id' => 2],
            ['variant_id' => 3, 'tag_id' => 4],
            ['variant_id' => 4, 'tag_id' => 3],
            ['variant_id' => 4, 'tag_id' => 4],
            ['variant_id' => 5, 'tag_id' => 3],
            ['variant_id' => 5, 'tag_id' => 4],
            ['variant_id' => 6, 'tag_id' => 1],
            ['variant_id' => 6, 'tag_id' => 5],
        ]);
    }
}
