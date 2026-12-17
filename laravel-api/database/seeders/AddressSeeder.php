<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AddressSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('addresses')->insert([
            [
                'id' => 1,
                'user_id' => 2,
                'recipient_name' => 'Rudi Kolektor',
                'contact_phone' => '081299988877',
                'address' => 'Jl. Puzzle Raya No. 12',
                'city' => 'Jakarta Selatan',
                'zone_id' => 1,
                'is_default' => true,
                'is_active' => true,
            ],
        ]);
    }
}
