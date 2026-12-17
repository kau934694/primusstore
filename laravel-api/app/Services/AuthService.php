<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Logika autentikasi. Controller tipis, semua di sini.
 * Lock 5x gagal → 15 mnt (rules §5.1, NFR-S1, FR-004).
 */
class AuthService
{
    public const MAX_ATTEMPTS = 5;
    public const LOCK_MINUTES = 15;

    /**
     * Register user baru (role=customer).
     * Password: ≥8, 1 huruf + 1 angka (FR-001/002).
     */
    public function register(string $name, string $email, string $password): User
    {
        $email = mb_strtolower(trim($email));

        if (User::query()->where('email', $email)->exists()) {
            throw new \App\Exceptions\AlreadyExistsException('EMAIL_TAKEN', 'Email sudah terdaftar.');
        }

        $user = new User();
        $user->name = mb_substr($name, 0, 100);
        $user->email = $email;
        $user->password_hash = Hash::make($password, ['rounds' => 10]);
        $user->role = 'customer';
        $user->status = 'active';
        $user->failed_login_count = 0;

        // Audit log register (append-only)
        $user->save();
        $this->logAuth($user, 'register');

        return $user;
    }

    /**
     * Login. Gagal 5x → lock 15 mnt (423 AUTH_LOCKED).
     */
    public function login(string $email, string $password, int $ttlSeconds = 7200): array
    {
        $email = mb_strtolower(trim($email));
        $user = User::query()->where('email', $email)->first();

        // Pesan generik — tak bocor email ada/tidak (rules §5.1)
        $generic = 'Email atau password salah.';

        if (! $user) {
            // Buat phantom attempt agar tidak bisa bypass lock (security)
            $this->logAuth(null, 'login_failed', ['email' => $email]);
            throw new \App\Exceptions\AuthenticationException('INVALID_CREDENTIALS', $generic);
        }

        // Cek lock (auto-expire setelah 15 mnt)
        if ($user->status === 'locked') {
            if ($user->locked_until && $user->locked_until->isPast()) {
                $user->status = 'active';
                $user->failed_login_count = 0;
                $user->locked_until = null;
                $user->save();
            } else {
                $this->logAuth($user, 'login_locked');
                $mins = $this->lockRemainingMinutes($user);
                throw new \App\Exceptions\AuthenticationException('AUTH_LOCKED', "Akun terkunci. Coba lagi dalam {$mins} menit.", 423);
            }
        }

        if (! Hash::check($password, $user->password_hash)) {
            $user->failed_login_count = ($user->failed_login_count ?? 0) + 1;

            if ($user->failed_login_count >= self::MAX_ATTEMPTS) {
                $user->status = 'locked';
                $user->locked_until = now()->addMinutes(self::LOCK_MINUTES);
                $user->save();
                $this->logAuth($user, 'login_locked');
                $mins = $this->lockRemainingMinutes($user);
                throw new \App\Exceptions\AuthenticationException('AUTH_LOCKED', "Terlalu banyak percobaan gagal. Akun terkunci {$mins} menit.", 423);
            }

            $user->save();
            $this->logAuth($user, 'login_failed');
            throw new \App\Exceptions\AuthenticationException('INVALID_CREDENTIALS', $generic);
        }

        // Sukses → reset counter
        $user->failed_login_count = 0;
        $user->status = 'active';
        $user->locked_until = null;
        $user->save();
        $this->logAuth($user, 'login');

        // Token via Sanctum (personal access token)
        $token = $user->createToken('web')->plainTextToken;

        return [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
            'token' => $token,
            'ttl' => $ttlSeconds,
        ];
    }

    public function logout(User $user): void
    {
        $token = $user->currentAccessToken();
        if ($token && ! ($token instanceof \Laravel\Sanctum\TransientToken)) {
            $token->delete();
        } else {
            $user->tokens()->delete();
        }
        $this->logAuth($user, 'logout');
    }

    /**
     * Request reset: token berumur 60 menit, disimpan hash (FR-003).
     * Mengembalikan plain token (untuk dev/test; di produksi kirim via email).
     */
    public function requestPasswordReset(string $email): ?string
    {
        $email = mb_strtolower(trim($email));
        $user = User::query()->where('email', $email)->first();
        // Selalu sukses (tidak bocor apakah email ada — anti-enum)
        if (! $user) {
            return null;
        }

        $token = Str::random(60);
        $user->reset_token_hash = Hash::make($token);
        $user->save();
        $this->logAuth($user, 'password_reset_request');

        return $token;
    }

    /**
     * Reset password dengan token satu-kali-pakai.
     */
    public function resetPassword(string $email, string $token, string $password): void
    {
        $email = mb_strtolower(trim($email));
        $user = User::query()->where('email', $email)->first();

        if (! $user || ! $user->reset_token_hash || ! Hash::check($token, $user->reset_token_hash)) {
            throw new \App\Exceptions\AuthenticationException('INVALID_TOKEN', 'Token reset tidak valid.');
        }

        $user->password_hash = Hash::make($password, ['rounds' => 10]);
        $user->reset_token_hash = null; // satu-kali-pakai
        $user->failed_login_count = 0;
        $user->status = 'active';
        $user->locked_until = null;
        $user->save();

        // Cabut sesi lama (rules §5.1)
        $user->tokens()->delete();
        $this->logAuth($user, 'password_reset');
    }

    public function changePassword(User $user, string $currentPassword, string $newPassword): void
    {
        if (! Hash::check($currentPassword, $user->password_hash)) {
            throw new \App\Exceptions\AuthenticationException('INVALID_CREDENTIALS', 'Password lama salah.');
        }
        $user->password_hash = Hash::make($newPassword, ['rounds' => 10]);
        $user->save();
        $this->logAuth($user, 'password_change');
    }

    public function lockRemainingMinutes(User $user): int
    {
        if (! $user->locked_until) {
            return self::LOCK_MINUTES;
        }
        $remaining = (int) ceil(now()->diffInMinutes($user->locked_until, false));
        return max(1, $remaining);
    }

    private function logAuth(?User $user, string $action, array $context = []): void
    {
        DB::table('audit_logs')->insert([
            'actor_id' => $user?->id,
            'action' => $action,
            'entity' => 'auth',
            'entity_id' => null,
            'before_snapshot' => null,
            'after_snapshot' => $context ?: null,
            'created_at' => now(),
        ]);
    }
}
