<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SkuSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('skus')->insert([
            ['id' => 1, 'code' => 'RC3-STAN-EASY', 'product_id' => 1, 'variant_id' => 1, 'stock_qty' => 50, 'hpp' => 95000, 'is_active' => true],
            ['id' => 2, 'code' => 'RC3-PRO-MED', 'product_id' => 1, 'variant_id' => 2, 'stock_qty' => 20, 'hpp' => 120000, 'is_active' => true],
            ['id' => 3, 'code' => 'BR6-STD-MED', 'product_id' => 2, 'variant_id' => 3, 'stock_qty' => 30, 'hpp' => 150000, 'is_active' => true],
            ['id' => 4, 'code' => 'BR6-DLX-EXP', 'product_id' => 2, 'variant_id' => 4, 'stock_qty' => 10, 'hpp' => 190000, 'is_active' => true],
            ['id' => 5, 'code' => 'GP12-STD', 'product_id' => 3, 'variant_id' => 5, 'stock_qty' => 25, 'hpp' => 240000, 'is_active' => true],
            ['id' => 6, 'code' => 'PC2-MINI-EASY', 'product_id' => 4, 'variant_id' => 6, 'stock_qty' => 40, 'hpp' => 55000, 'is_active' => true],
        ]);
    }
}
