<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ZoneSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('zones')->insert([
            ['id' => 1, 'name' => 'Jakarta & Depok', 'base_rate' => 10000, 'per_gram_rate' => 50, 'is_cod_area' => true, 'is_active' => true],
            ['id' => 2, 'name' => 'Bogor & Bekasi', 'base_rate' => 15000, 'per_gram_rate' => 60, 'is_cod_area' => true, 'is_active' => true],
            ['id' => 3, 'name' => 'Surabaya', 'base_rate' => 25000, 'per_gram_rate' => 80, 'is_cod_area' => false, 'is_active' => true],
            ['id' => 4, 'name' => 'Medan', 'base_rate' => 30000, 'per_gram_rate' => 90, 'is_cod_area' => false, 'is_active' => true],
        ]);
    }
}
