<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_no', 30)->unique();
            $table->unsignedBigInteger('user_id')->comment('wajib akun (A6)');
            $table->unsignedBigInteger('address_id')->comment('snapshot alamat checkout');
            $table->unsignedBigInteger('courier_id')->nullable()->comment('Primus Send');
            $table->unsignedBigInteger('zone_id')->comment('snapshot zona (A3)');
            $table->decimal('subtotal', 14, 0)->comment('dikunci saat order dibuat');
            $table->decimal('shipping_cost', 14, 0)->default(0);
            $table->decimal('discount', 14, 0)->default(0)->comment('snapshot dari voucher');
            $table->decimal('total', 14, 0)->comment('subtotal + ongkir - diskon');
            $table->unsignedBigInteger('voucher_id')->nullable()->comment('1 voucher per order (A2)');
            $table->enum('status', ['new', 'processing', 'ready', 'shipped', 'delivered', 'cancelled', 'refunded'])->default('new');
            $table->enum('cancel_reason', ['stok', 'pelanggan', 'sistem'])->nullable();
            $table->unsignedBigInteger('cancelled_by')->nullable();
            $table->timestamp('paid_at')->nullable()->comment('KPI O3');
            $table->timestamp('ready_at')->nullable()->comment('SLA O5 <= 15 mnt');
            $table->unsignedBigInteger('cs_ticket_id')->nullable()->comment('KPI O1');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index('user_id');
            $table->index(['user_id', 'status']);
            $table->index(['status', 'created_at']);
            $table->index('address_id');
            $table->index('zone_id');
            $table->index('voucher_id');
            $table->index('courier_id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('restrict');
            $table->foreign('address_id')->references('id')->on('addresses')->onDelete('restrict');
            $table->foreign('courier_id')->references('id')->on('couriers')->onDelete('restrict');
            $table->foreign('zone_id')->references('id')->on('zones')->onDelete('restrict');
            $table->foreign('voucher_id')->references('id')->on('vouchers')->onDelete('set null');
            $table->foreign('cancelled_by')->references('id')->on('users')->onDelete('set null');
        });
        \Illuminate\Support\Facades\DB::statement('ALTER TABLE orders ADD CONSTRAINT chk_orders_total CHECK (total = subtotal + shipping_cost - discount)');

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('sku_id');
            $table->unsignedInteger('qty');
            $table->decimal('unit_price', 14, 0)->comment('SNAPSHOT harga saat order (rules 1.2)');
            $table->decimal('subtotal', 14, 0)->comment('qty x unit_price');
            $table->index('order_id');
            $table->index('sku_id');
            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
            $table->foreign('sku_id')->references('id')->on('skus')->onDelete('restrict');
        });
        \Illuminate\Support\Facades\DB::statement('ALTER TABLE order_items ADD CONSTRAINT chk_oi_subtotal CHECK (subtotal = qty * unit_price)');

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id')->unique()->comment('1 order = 1 pembayaran (A2)');
            $table->enum('method', ['qris', 'transfer', 'cod']);
            $table->enum('status', ['pending', 'paid', 'refunded', 'cancelled'])->default('pending');
            $table->string('reference', 100)->nullable()->comment('no. transfer / id verifikasi API');
            $table->unsignedBigInteger('verified_by')->nullable()->comment('admin mark lunas (QRIS statis / fallback R7)');
            $table->boolean('is_verified_api')->default(false);
            $table->timestamp('paid_at')->nullable()->comment('KPI O3');
            $table->timestamps();
            $table->index('status');
            $table->index('paid_at');
            $table->index('method');
            $table->index('verified_by');
            $table->foreign('order_id')->references('id')->on('orders')->onDelete('restrict');
            $table->foreign('verified_by')->references('id')->on('users')->onDelete('set null');
        });

        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id')->unique();
            $table->unsignedBigInteger('courier_id')->nullable();
            $table->enum('status', ['ready', 'picked', 'in_transit', 'delivered'])->default('ready');
            $table->timestamp('picked_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index('status');
            $table->index('courier_id');
            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
            $table->foreign('courier_id')->references('id')->on('couriers')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipments');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
