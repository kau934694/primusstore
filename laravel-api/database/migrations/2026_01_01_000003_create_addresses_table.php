<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('recipient_name', 100);
            $table->string('contact_phone', 20);
            $table->string('address', 255);
            $table->string('city', 100);
            $table->unsignedBigInteger('zone_id');
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true)->comment('hapus ter-order -> nonaktifkan (FR-035)');
            $table->softDeletes();
            $table->timestamps();
            $table->index('user_id');
            $table->index(['user_id', 'is_default']);
            $table->index('zone_id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('zone_id')->references('id')->on('zones')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};
