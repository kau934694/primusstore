<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_creates_customer_and_returns_token(): void
    {
        $res = $this->postJson('/api/v1/auth/register', [
            'name'     => 'Budi',
            'email'    => 'budi@test.com',
            'password' => 'pass1234',
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('user.email', 'budi@test.com')
            ->assertJsonPath('user.role', 'customer')
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role']]);

        $this->assertDatabaseHas('users', ['email' => 'budi@test.com', 'role' => 'customer']);
    }

    public function test_register_rejects_weak_password(): void
    {
        $res = $this->postJson('/api/v1/auth/register', [
            'name'     => 'Budi',
            'email'    => 'weak@test.com',
            'password' => 'short1',
        ]);

        $res->assertStatus(422);
    }

    public function test_login_returns_token_and_me_works(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Ani', 'email' => 'ani@test.com', 'password' => 'pass1234',
        ]);

        $res = $this->postJson('/api/v1/auth/login', [
            'email' => 'ani@test.com', 'password' => 'pass1234',
        ]);

        $res->assertStatus(200)->assertJsonStructure(['token', 'user']);
        $token = $res->json('token');

        $me = $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/v1/auth/me');
        $me->assertStatus(200)->assertJsonPath('data.email', 'ani@test.com');
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Ani', 'email' => 'ani2@test.com', 'password' => 'pass1234',
        ]);

        $res = $this->postJson('/api/v1/auth/login', [
            'email' => 'ani2@test.com', 'password' => 'wrongpass1',
        ]);

        $res->assertStatus(401)->assertJsonPath('error.code', 'INVALID_CREDENTIALS');
    }

    public function test_lock_after_5_failed_attempts(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Lock', 'email' => 'lock@test.com', 'password' => 'pass1234',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => 'lock@test.com', 'password' => 'wrong'.$i,
            ]);
        }

        $res = $this->postJson('/api/v1/auth/login', [
            'email' => 'lock@test.com', 'password' => 'wrongx',
        ]);

        $res->assertStatus(423)->assertJsonPath('error.code', 'AUTH_LOCKED');
        $this->assertDatabaseHas('users', ['email' => 'lock@test.com', 'status' => 'locked']);
    }

    public function test_password_reset_flow(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Reset', 'email' => 'reset@test.com', 'password' => 'pass1234',
        ]);

        $req = $this->postJson('/api/v1/auth/password-reset', ['email' => 'reset@test.com']);
        $req->assertStatus(200);
        $token = $req->json('token');
        $this->assertNotEmpty($token);

        $restore = $this->postJson('/api/v1/auth/password-restore', [
            'email'    => 'reset@test.com',
            'token'    => $token,
            'password' => 'newpass12',
        ]);
        $restore->assertStatus(200);

        // login with new password works
        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'reset@test.com', 'password' => 'newpass12',
        ]);
        $login->assertStatus(200);
    }

    public function test_customer_cannot_access_admin_route(): void
    {
        $reg = $this->postJson('/api/v1/auth/register', [
            'name' => 'Cust', 'email' => 'cust@test.com', 'password' => 'pass1234',
        ]);
        $token = $reg->json('token');

        $res = $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/v1/admin/health');
        $res->assertStatus(403)->assertJsonPath('error.code', 'FORBIDDEN');
    }

    public function test_admin_can_access_admin_route(): void
    {
        // create admin directly
        $admin = \App\Models\User::create([
            'name' => 'Admin', 'email' => 'admin@test.com',
            'password_hash' => \Illuminate\Support\Facades\Hash::make('admin123', ['rounds' => 4]),
            'role' => 'admin', 'status' => 'active',
        ]);
        $token = $admin->createToken('web')->plainTextToken;

        $res = $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/v1/admin/health');
        $res->assertStatus(200)->assertJsonPath('status', 'ok');
    }

    public function test_logout_revokes_token(): void
    {
        $reg = $this->postJson('/api/v1/auth/register', [
            'name' => 'Out', 'email' => 'out@test.com', 'password' => 'pass1234',
        ]);
        $token = $reg->json('token');

        $this->withHeader('Authorization', 'Bearer '.$token)->postJson('/api/v1/auth/logout')->assertStatus(200);

        $this->app['auth']->forgetGuards();
        $me = $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/v1/auth/me');
        $me->assertStatus(401);
    }
}
