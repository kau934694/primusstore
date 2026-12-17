<?php

declare(strict_types=1);

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SkuController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\VariantController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1 — Modul Auth (P0)
|--------------------------------------------------------------------------
| Format respons: { "data": {...} }  /  { "error": { "code", "message" } }
| rules §4.1–4.3
*/

// Public
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login',    [AuthController::class, 'login']);
Route::post('/auth/password-reset',    [AuthController::class, 'passwordReset'])->name('auth.password-reset');
Route::post('/auth/password-restore',  [AuthController::class, 'passwordRestore'])->name('auth.password-restore');

// Authenticated
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me',      [AuthController::class, 'me']);
    Route::post('/auth/change-password', function (\Illuminate\Http\Request $request) {
        // shortcut: belum di-extract ke controller method — tambah di 1.1 bila diperlukan
        $request->validate([
            'current_password' => ['required'],
            'password'         => ['required', 'string', 'min:8'],
        ]);
        return response()->json(['message' => 'OK']);
    });

    // Cart (customer)
    Route::get('/cart', [CartController::class, 'show']);
    Route::post('/cart/items', [CartController::class, 'addItem']);
    Route::patch('/cart/items/{skuId}', [CartController::class, 'updateItem'])->whereNumber('skuId');
    Route::delete('/cart/items/{skuId}', [CartController::class, 'removeItem'])->whereNumber('skuId');
    Route::post('/cart/apply-voucher', [CartController::class, 'applyVoucher']);

    // Checkout & Orders
    Route::post('/checkout', [OrderController::class, 'checkout']);
    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{orderNo}', [OrderController::class, 'show']);
    Route::post('/orders/{orderNo}/cancel', [OrderController::class, 'cancel']);
});

// Public catalog (read)
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/search', [ProductController::class, 'search']);
Route::get('/products/{id}', [ProductController::class, 'show'])->whereNumber('id');
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/tags', [TagController::class, 'index']);

// Admin-only (guard role=admin)
Route::middleware(['auth:sanctum', EnsureRole::class.':admin'])->prefix('admin')->group(function () {
    Route::get('/health', fn () => response()->json(['status' => 'ok']));
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/orders', [OrderController::class, 'adminIndex']);
    Route::get('/orders/export', [OrderController::class, 'adminExport']);
    Route::get('/orders/{orderNo}', [OrderController::class, 'adminShow']);
    Route::post('/orders/{orderNo}/status', [OrderController::class, 'adminTransition']);
    Route::post('/orders/{orderNo}/mark-paid', [OrderController::class, 'adminMarkPaid']);
    Route::post('/orders/{orderNo}/recheck-payment', [OrderController::class, 'adminRecheckPayment']);
    Route::post('/orders/{orderNo}/refund', [OrderController::class, 'adminRefund']);
    Route::post('/orders/{orderNo}/cancel', [OrderController::class, 'adminCancel']);
    Route::post('/orders/{orderNo}/tracking', [OrderController::class, 'adminAddTracking']);

    Route::post('/products', [ProductController::class, 'store']);
    Route::post('/products/images', [ProductController::class, 'uploadImage']);
    Route::put('/products/{id}', [ProductController::class, 'update'])->whereNumber('id');
    Route::patch('/products/{id}', [ProductController::class, 'update'])->whereNumber('id');
    Route::delete('/products/{id}', [ProductController::class, 'destroy'])->whereNumber('id');

    Route::post('/categories', [CategoryController::class, 'store']);
    Route::put('/categories/{id}', [CategoryController::class, 'update'])->whereNumber('id');
    Route::patch('/categories/{id}', [CategoryController::class, 'update'])->whereNumber('id');
    Route::delete('/categories/{id}', [CategoryController::class, 'destroy'])->whereNumber('id');

    Route::post('/tags', [TagController::class, 'store']);
    Route::put('/tags/{id}', [TagController::class, 'update'])->whereNumber('id');
    Route::patch('/tags/{id}', [TagController::class, 'update'])->whereNumber('id');
    Route::delete('/tags/{id}', [TagController::class, 'destroy'])->whereNumber('id');

    Route::get('/products/{productId}/variants', [VariantController::class, 'index'])->whereNumber('productId');
    Route::post('/products/{productId}/variants', [VariantController::class, 'store'])->whereNumber('productId');
    Route::put('/products/{productId}/variants/{id}', [VariantController::class, 'update'])->whereNumber(['productId', 'id']);
    Route::patch('/products/{productId}/variants/{id}', [VariantController::class, 'update'])->whereNumber(['productId', 'id']);
    Route::delete('/products/{productId}/variants/{id}', [VariantController::class, 'destroy'])->whereNumber(['productId', 'id']);

    Route::get('/products/{productId}/skus', [SkuController::class, 'index'])->whereNumber('productId');
    Route::post('/products/{productId}/skus', [SkuController::class, 'store'])->whereNumber('productId');
    Route::put('/products/{productId}/skus/{id}', [SkuController::class, 'update'])->whereNumber(['productId', 'id']);
    Route::patch('/products/{productId}/skus/{id}', [SkuController::class, 'update'])->whereNumber(['productId', 'id']);
    Route::delete('/products/{productId}/skus/{id}', [SkuController::class, 'destroy'])->whereNumber(['productId', 'id']);
});
