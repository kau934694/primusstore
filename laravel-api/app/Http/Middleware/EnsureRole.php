<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guard role (rules §5, A4). /admin/* = admin saja; customer ditolak 403.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['error' => ['code' => 'UNAUTHORIZED', 'message' => 'Login diperlukan.']], 401);
        }

        if ($user->status === 'locked') {
            return response()->json(['error' => ['code' => 'AUTH_LOCKED', 'message' => 'Akun terkunci.']], 423);
        }

        if ($role === 'admin' && $user->role !== 'admin') {
            return response()->json(['error' => ['code' => 'FORBIDDEN', 'message' => 'Akses ditolak.']], 403);
        }

        return $next($request);
    }
}
