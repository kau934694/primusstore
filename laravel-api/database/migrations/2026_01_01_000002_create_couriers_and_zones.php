<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('couriers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('region', 100)->comment('wilayah');
            $table->string('phone', 20)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index('region');
            $table->index('is_active');
        });

        Schema::create('zones', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique()->comment('zona pickup sederhana (A3)');
            $table->decimal('base_rate', 14, 0)->default(0)->comment('tarif dasar per zona, Rp bulat (A1)');
            $table->decimal('per_gram_rate', 10, 0)->default(0)->comment('tambahan per gram, Rp');
            $table->boolean('is_cod_area')->default(false)->comment('area COD tercatat (FR-032)');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zones');
        Schema::dropIfExists('couriers');
    }
};
