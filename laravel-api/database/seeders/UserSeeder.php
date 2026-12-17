<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('users')->insert([
            [
                'id' => 1,
                'name' => 'Super Admin',
                'email' => 'admin@primus.id',
                'password_hash' => Hash::make('admin123', ['rounds' => 10]),
                'role' => 'admin',
                'status' => 'active',
            ],
            [
                'id' => 2,
                'name' => 'Rudi Kolektor',
                'email' => 'rudi@mail.com',
                'password_hash' => Hash::make('customer123', ['rounds' => 10]),
                'role' => 'customer',
                'status' => 'active',
            ],
        ]);
    }
}
