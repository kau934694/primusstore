<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        DB::table('categories')->insert([
            ['id' => 1, 'name' => 'Speedcube', 'parent_id' => null, 'is_active' => true],
            ['id' => 2, 'name' => 'Burr & Mechanical', 'parent_id' => null, 'is_active' => true],
            ['id' => 3, 'name' => 'Gear Puzzle', 'parent_id' => null, 'is_active' => true],
            ['id' => 4, 'name' => 'Speedcube 2x2', 'parent_id' => 1, 'is_active' => true],
            ['id' => 5, 'name' => 'Speedcube 3x3', 'parent_id' => 1, 'is_active' => true],
        ]);
    }
}
