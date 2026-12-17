<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->comment('harus sudah beli SKU tsb (FR-037)');
            $table->unsignedBigInteger('sku_id');
            $table->tinyInteger('rating')->unsigned()->comment('1-5');
            $table->text('comment')->nullable();
            $table->enum('status', ['visible', 'hidden', 'deleted'])->default('visible');
            $table->timestamps();
            $table->unique(['user_id', 'sku_id'], 'uq_reviews_user_sku');
            $table->index('sku_id');
            $table->index('status');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('sku_id')->references('id')->on('skus')->onDelete('restrict');
        });
        \Illuminate\Support\Facades\DB::statement('ALTER TABLE reviews ADD CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5)');

        Schema::create('cs_tickets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('order_id')->nullable();
            $table->string('subject', 190);
            $table->text('body');
            $table->enum('status', ['open', 'in_progress', 'resolved', 'closed'])->default('open');
            $table->unsignedBigInteger('resolved_by')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index('user_id');
            $table->index('order_id');
            $table->index(['status', 'created_at']);
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('order_id')->references('id')->on('orders')->onDelete('set null');
            $table->foreign('resolved_by')->references('id')->on('users')->onDelete('set null');
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor_id')->nullable()->comment('NULL = sistem');
            $table->string('action', 50)->comment('create/update/delete/mark_paid/cancel...');
            $table->string('entity', 50)->comment('product/order/payment/shipment/setting...');
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('before_snapshot')->nullable();
            $table->json('after_snapshot')->nullable();
            $table->timestamp('created_at')->default(\Illuminate\Support\Facades\DB::raw('CURRENT_TIMESTAMP'));
            $table->index(['entity', 'entity_id', 'created_at']);
            $table->index('actor_id');
            $table->index('created_at');
            $table->foreign('actor_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('cs_tickets');
        Schema::dropIfExists('reviews');
    }
};
