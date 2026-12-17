<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CourierSeeder::class,
            ZoneSeeder::class,
            UserSeeder::class,
            AddressSeeder::class,
            CategorySeeder::class,
            TagSeeder::class,
            ProductSeeder::class,
            VariantSeeder::class,
            SkuSeeder::class,
            VoucherSeeder::class,
            OrderSeeder::class,
        ]);
    }
}
