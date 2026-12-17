<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CourierSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('couriers')->insert([
            ['id' => 1, 'name' => 'Andi (Primus Send)', 'region' => 'Jakarta Raya', 'phone' => '081200000001', 'is_active' => true],
            ['id' => 2, 'name' => 'Budi (Primus Send)', 'region' => 'Banten', 'phone' => '081200000002', 'is_active' => true],
            ['id' => 3, 'name' => 'Citra (Primus Send)', 'region' => 'Jawa Barat', 'phone' => '081200000003', 'is_active' => true],
        ]);
    }
}
