<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VoucherSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('vouchers')->insert([
            ['id' => 1, 'code' => 'PROMO10', 'type' => 'percentage', 'value' => 10, 'min_purchase' => 0, 'min_items' => 1, 'usage_limit' => 100, 'used_count' => 0, 'valid_from' => '2026-01-01', 'valid_until' => '2026-12-31', 'is_active' => true],
            ['id' => 2, 'code' => 'GRATISOJK', 'type' => 'free_shipping', 'value' => 0, 'min_purchase' => 300000, 'min_items' => 1, 'usage_limit' => 50, 'used_count' => 0, 'valid_from' => '2026-01-01', 'valid_until' => '2026-06-30', 'is_active' => true],
        ]);
    }
}
