<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->unsignedBigInteger('parent_id')->nullable()->comment('NULL = level 1; max 2 level (FR-008)');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index('parent_id');
            $table->foreign('parent_id')->references('id')->on('categories')->onDelete('cascade');
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            $table->enum('type', ['difficulty', 'material', 'other']);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['type', 'name']);
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name', 190);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('category_id');
            $table->decimal('price', 14, 0)->comment('harga induk ref, Rp bulat (A1)');
            $table->unsignedInteger('weight_grams')->default(0);
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
            $table->timestamps();
            $table->index('category_id');
            $table->index('status');
            $table->index('price');
            $table->fullText(['name', 'description'], 'ft_products_search');
            $table->foreign('category_id')->references('id')->on('categories')->onDelete('restrict');
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->string('url', 255);
            $table->boolean('is_primary')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamp('created_at')->default(\Illuminate\Support\Facades\DB::raw('CURRENT_TIMESTAMP'));
            $table->index('product_id');
            $table->index(['product_id', 'is_primary']);
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
        });

        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->string('name', 100)->comment('label kombinasi, mis. Expert-Kayu');
            $table->decimal('price', 14, 0)->comment('harga per-varian (A1)');
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['product_id', 'name']);
            $table->index('product_id');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
        });

        Schema::create('variant_tags', function (Blueprint $table) {
            $table->unsignedBigInteger('variant_id');
            $table->unsignedBigInteger('tag_id');
            $table->primary(['variant_id', 'tag_id']);
            $table->index('tag_id');
            $table->foreign('variant_id')->references('id')->on('product_variants')->onDelete('cascade');
            $table->foreign('tag_id')->references('id')->on('tags')->onDelete('cascade');
        });

        Schema::create('skus', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique()->comment('1 SKU = 1 kombinasi varian (A8)');
            $table->unsignedBigInteger('product_id')->comment('denormalisasi utk query cepat');
            $table->unsignedBigInteger('variant_id');
            $table->unsignedInteger('stock_qty')->default(0)->comment('stok per-SKU (O2)');
            $table->decimal('hpp', 14, 0)->nullable()->comment('untuk margin, tak tampil ke customer');
            $table->boolean('is_active')->default(true)->comment('ter-order hanya nonaktifkan');
            $table->softDeletes();
            $table->timestamps();
            $table->index('product_id');
            $table->index('variant_id');
            $table->index('stock_qty');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('restrict');
            $table->foreign('variant_id')->references('id')->on('product_variants')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('skus');
        Schema::dropIfExists('variant_tags');
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('products');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('categories');
    }
};
