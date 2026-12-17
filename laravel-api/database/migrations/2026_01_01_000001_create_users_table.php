<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('email', 190)->unique();
            $table->string('password_hash', 255)->comment('bcrypt/argon2');
            $table->enum('role', ['customer', 'admin'])->default('customer')->comment('1 super-admin (A4)');
            $table->enum('status', ['active', 'locked'])->default('active');
            $table->tinyInteger('failed_login_count')->unsigned()->default(0);
            $table->timestamp('locked_until')->nullable()->comment('FR-004: lock 5x gagal → 15 mnt');
            $table->string('remember_token', 100)->nullable();
            $table->string('reset_token_hash', 255)->nullable()->comment('reset password satu-kali-pakai');
            $table->timestamps();
            $table->index('role');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
