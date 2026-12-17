<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->enum('status', ['active', 'converted', 'abandoned'])->default('active');
            $table->timestamps();
            $table->index(['user_id', 'status']);
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });

        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cart_id');
            $table->unsignedBigInteger('sku_id');
            $table->unsignedInteger('qty')->default(1);
            $table->timestamps();
            $table->unique(['cart_id', 'sku_id']);
            $table->index('sku_id');
            $table->foreign('cart_id')->references('id')->on('carts')->onDelete('cascade');
            $table->foreign('sku_id')->references('id')->on('skus')->onDelete('restrict');
        });

        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->enum('type', ['percentage', 'fixed', 'free_shipping']);
            $table->decimal('value', 14, 0)->comment('% atau Rp (A1)');
            $table->decimal('min_purchase', 14, 0)->default(0);
            $table->unsignedInteger('min_items')->default(1);
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->date('valid_from');
            $table->date('valid_until');
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
            $table->timestamps();
            $table->index(['valid_from', 'valid_until', 'is_active']);
        });
        \Illuminate\Support\Facades\DB::statement('ALTER TABLE vouchers ADD CONSTRAINT chk_vouchers_value CHECK (value >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('vouchers');
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('carts');
    }
};
