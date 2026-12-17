<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\PasswordResetRequest;
use App\Http\Requests\RegisterRequest;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $auth) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = $this->auth->register($request->name, $request->email, $request->password);

        $result = $this->auth->login($request->email, $request->password);
        $result['user']['id'] = $user->id;

        return response()->json($result, 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        return response()->json($this->auth->login($request->email, $request->password));
    }

    public function logout(Request $request): JsonResponse
    {
        $this->auth->logout($request->user());
        return response()->json(['message' => 'Logged out.'], 200);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        return response()->json([
            'data' => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
                'role'  => $user->role,
            ],
        ]);
    }

    public function passwordReset(PasswordResetRequest $request): JsonResponse
    {
        $token = $this->auth->requestPasswordReset($request->email);
        // Selalu 200 — tak bocor apakah email terdaftar (anti-enum, rules §5.1)
        $payload = ['message' => 'Jika email terdaftar, link reset telah dikirim.'];
        // shortcut: token dikembalikan di non-production agar flow reset bisa diuji tanpa email
        if ($token && app()->environment('local', 'testing')) {
            $payload['token'] = $token;
        }
        return response()->json($payload);
    }

    public function passwordRestore(\Illuminate\Http\Request $request): JsonResponse
    {
        $data = $request->validate([
            'email'    => ['required', 'email', 'max:190'],
            'token'    => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'regex:/(?=.*[a-zA-Z])(?=.*[0-9])/'],
        ]);

        $this->auth->resetPassword($data['email'], $data['token'], $data['password']);
        return response()->json(['message' => 'Password berhasil diubah.']);
    }
}
