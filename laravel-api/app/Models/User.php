<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Skema DB memakai `password_hash` (bukan `password`).
 * Guard auth: Sanctum token, konfigurasi full step 1.1.
 */
class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'name',
        'email',
        'password_hash',
        'role',
        'status',
    ];

    protected $hidden = [
        'password_hash',
        'remember_token',
        'reset_token_hash',
    ];

    public function getAuthPassword(): string
    {
        return (string) $this->password_hash;
    }

    protected function casts(): array
    {
        return [
            'failed_login_count' => 'integer',
            'locked_until'       => 'datetime',
        ];
    }
}
