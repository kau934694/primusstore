<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Carbon;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = 1;
        $customerId = 2;
        $addressId = 1;
        $courierId = 1;
        $zoneId = 1;
        $now = Carbon::now()->format('Y-m-d H:i:s');

        // Order 1: delivered (PS-20260101-0001)
        DB::table('orders')->insert([
            'id' => 1,
            'order_no' => 'PS-20260101-0001',
            'user_id' => $customerId,
            'address_id' => $addressId,
            'courier_id' => $courierId,
            'zone_id' => $zoneId,
            'subtotal' => 300000,
            'shipping_cost' => 10000,
            'discount' => 0,
            'total' => 310000,
            'voucher_id' => null,
            'status' => 'delivered',
            'cancelled_by' => null,
            'paid_at' => $now,
            'ready_at' => $now,
            'cs_ticket_id' => null,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('order_items')->insert([
            ['id' => 1, 'order_id' => 1, 'sku_id' => 1, 'qty' => 1, 'unit_price' => 150000, 'subtotal' => 150000],
            ['id' => 2, 'order_id' => 1, 'sku_id' => 3, 'qty' => 1, 'unit_price' => 150000, 'subtotal' => 150000],
        ]);

        DB::table('payments')->insert([
            'id' => 1,
            'order_id' => 1,
            'method' => 'qris',
            'status' => 'paid',
            'reference' => 'QRIS-20260101-0001',
            'verified_by' => $adminId,
            'is_verified_api' => false,
            'paid_at' => $now,
        ]);

        DB::table('shipments')->insert([
            'id' => 1,
            'order_id' => 1,
            'courier_id' => $courierId,
            'status' => 'delivered',
            'picked_at' => $now,
            'delivered_at' => $now,
            'notes' => 'Dikirim via Primus Send - Jakarta',
        ]);

        // Order 2: processing (PS-20260102-0002, voucher PROMO10)
        DB::table('orders')->insert([
            'id' => 2,
            'order_no' => 'PS-20260102-0002',
            'user_id' => $customerId,
            'address_id' => $addressId,
            'courier_id' => $courierId,
            'zone_id' => $zoneId,
            'subtotal' => 450000,
            'shipping_cost' => 10000,
            'discount' => 45000,
            'total' => 415000,
            'voucher_id' => 1,
            'status' => 'processing',
            'cancelled_by' => null,
            'paid_at' => $now,
            'ready_at' => $now,
            'cs_ticket_id' => null,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('order_items')->insert([
            ['id' => 3, 'order_id' => 2, 'sku_id' => 5, 'qty' => 1, 'unit_price' => 350000, 'subtotal' => 350000],
            ['id' => 4, 'order_id' => 2, 'sku_id' => 6, 'qty' => 1, 'unit_price' => 100000, 'subtotal' => 100000],
        ]);

        DB::table('payments')->insert([
            'id' => 2,
            'order_id' => 2,
            'method' => 'transfer',
            'status' => 'paid',
            'reference' => 'TRF-20260102-88412',
            'verified_by' => $adminId,
            'is_verified_api' => true,
            'paid_at' => $now,
        ]);

        DB::table('shipments')->insert([
            'id' => 2,
            'order_id' => 2,
            'courier_id' => $courierId,
            'status' => 'in_transit',
            'picked_at' => $now,
            'delivered_at' => null,
            'notes' => 'Dalam perjalanan ke zona Jakarta',
        ]);

        // Perbarui used_count voucher
        DB::table('vouchers')->where('code', 'PROMO10')->update(['used_count' => 1]);

        // Reviews
        DB::table('reviews')->insert([
            ['id' => 1, 'user_id' => $customerId, 'sku_id' => 1, 'rating' => 5, 'comment' => 'Cube mulus, stiker rapi. Cocok anak.', 'status' => 'visible'],
            ['id' => 2, 'user_id' => $customerId, 'sku_id' => 3, 'rating' => 4, 'comment' => 'Kayu solid, butuh latihan sedikit.', 'status' => 'visible'],
        ]);

        // CS ticket
        DB::table('cs_tickets')->insert([
            ['id' => 1, 'user_id' => $customerId, 'order_id' => null, 'subject' => 'Tanya stok', 'body' => 'Kapan Burr Wood Deluxe expert masuk stok lagi?', 'status' => 'open', 'resolved_by' => null],
        ]);

        // Audit log
        DB::table('audit_logs')->insert([
            ['actor_id' => $adminId, 'action' => 'create', 'entity' => 'order', 'entity_id' => 1, 'before_snapshot' => null, 'after_snapshot' => '{"order_no":"PS-20260101-0001","status":"new"}'],
            ['actor_id' => $adminId, 'action' => 'mark_paid', 'entity' => 'payment', 'entity_id' => 1, 'before_snapshot' => '{"status":"pending"}', 'after_snapshot' => '{"status":"paid","method":"qris"}'],
            ['actor_id' => $adminId, 'action' => 'update', 'entity' => 'shipment', 'entity_id' => 1, 'before_snapshot' => '{"status":"ready"}', 'after_snapshot' => '{"status":"delivered"}'],
        ]);
    }
}
