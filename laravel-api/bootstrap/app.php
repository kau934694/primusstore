<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Exception handler for auth & business errors (rules §4.3)
        $exceptions->render(function (\App\Exceptions\AuthenticationException $e, \Illuminate\Http\Request $request): ?\Illuminate\Http\JsonResponse {
            return response()->json([
                'error' => [
                    'code'    => $e->errorCode,
                    'message' => $e->getMessage(),
                    'details' => $e->details ?: null,
                ],
            ], $e->httpStatus);
        });

        $exceptions->render(function (\App\Exceptions\AlreadyExistsException $e, \Illuminate\Http\Request $request): ?\Illuminate\Http\JsonResponse {
            return response()->json([
                'error' => [
                    'code'    => $e->errorCode,
                    'message' => $e->getMessage(),
                    'details' => $e->details ?: null,
                ],
            ], $e->httpStatus);
        });
    })->create();
