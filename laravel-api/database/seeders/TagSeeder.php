<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TagSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('tags')->insert([
            ['id' => 1, 'name' => 'Easy', 'type' => 'difficulty', 'is_active' => true],
            ['id' => 2, 'name' => 'Medium', 'type' => 'difficulty', 'is_active' => true],
            ['id' => 3, 'name' => 'Expert', 'type' => 'difficulty', 'is_active' => true],
            ['id' => 4, 'name' => 'Kayu', 'type' => 'material', 'is_active' => true],
            ['id' => 5, 'name' => 'Sintetis', 'type' => 'material', 'is_active' => true],
        ]);
    }
}
