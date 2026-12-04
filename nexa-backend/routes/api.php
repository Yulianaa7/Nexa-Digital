<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PortfolioController;
use App\Http\Controllers\Api\ServiceController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Nexa Digital Backend
|--------------------------------------------------------------------------
*/

// Health Check
Route::post('/cron/invoices', function (Request $request) {
    $secret = config('services.invoice_cron_secret');
    abort_unless(is_string($secret) && $secret !== '' && hash_equals($secret, $request->bearerToken() ?? ''), 403);
    $lock = \Illuminate\Support\Facades\Cache::lock('invoice-cron-http', 90);
    if (!$lock->get()) {
        return response()->noContent();
    }
    try {
        $exit = \Illuminate\Support\Facades\Artisan::call('invoices:deliver');
        return response()->json(['ok' => $exit === 0], $exit === 0 ? 200 : 503);
    } finally {
        $lock->release();
    }
});

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'service' => 'Nexa Digital API',
        'timestamp' => now()->toISOString(),
    ]);
});

// Authentication Routes (Client & Admin & Pegawai)
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'registerClient']);
    Route::post('/login', [AuthController::class, 'loginClient']);
    Route::post('/unified-login', [AuthController::class, 'loginUnified']);
    Route::post('/pegawai/login', [AuthController::class, 'loginPegawai']);
    Route::post('/admin/login', [AuthController::class, 'loginAdmin']);
    Route::get('/me', [AuthController::class, 'me'])->middleware('auth:sanctum');
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
});

// Clients & Users list
Route::get('/clients', [AuthController::class, 'getClients'])->middleware(['auth:sanctum', 'billing.access:staff']);
Route::get('/users', [AuthController::class, 'getUsers'])->middleware(['auth:sanctum', 'billing.access:staff']);

// Services & Packages (Product Management)
Route::get('/services', [ServiceController::class, 'index']);
Route::get('/services/{id}', [ServiceController::class, 'show']);
Route::post('/services', [ServiceController::class, 'store'])->middleware(['auth:sanctum', 'billing.access:staff']);
Route::put('/services/{id}', [ServiceController::class, 'update'])->middleware(['auth:sanctum', 'billing.access:staff']);
Route::delete('/services/{id}', [ServiceController::class, 'destroy'])->middleware(['auth:sanctum', 'billing.access:staff']);

// Orders & Tracking
Route::get('/orders', [OrderController::class, 'index'])->middleware('auth:sanctum');
Route::get('/orders/{id}', [OrderController::class, 'show'])->middleware(['auth:sanctum', 'billing.access']);
Route::post('/orders', [OrderController::class, 'store'])->middleware(['auth:sanctum', 'throttle:10,1']);
Route::patch('/orders/{id}/status', [OrderController::class, 'updateStatus'])->middleware(['auth:sanctum', 'billing.access:staff']);
Route::patch('/orders/{id}/payment', [OrderController::class, 'updatePayment'])->middleware(['auth:sanctum', 'billing.access:staff']);
Route::post('/orders/{id}/messages', [OrderController::class, 'addMessage'])->middleware(['auth:sanctum', 'billing.access']);

Route::post('/orders/{id}/checkout', [\App\Http\Controllers\Api\MidtransController::class, 'checkout'])->middleware(['auth:sanctum', 'throttle:12,1']);
Route::post('/orders/{id}/invoice-email', [InvoiceController::class, 'email'])->middleware(['auth:sanctum', 'billing.access', 'throttle:3,1']);
Route::post('/midtrans/notification', [\App\Http\Controllers\Api\MidtransController::class, 'notification']);

// Invoices
Route::get('/invoices', [InvoiceController::class, 'index'])->middleware('auth:sanctum');
Route::get('/invoices/{id}', [InvoiceController::class, 'show'])->middleware('auth:sanctum');

// Portfolio Projects
Route::get('/portfolio', [PortfolioController::class, 'index']);
Route::get('/portfolio/{id}', [PortfolioController::class, 'show']);

// Contact & Inquiries
Route::post('/contact', [ContactController::class, 'store']);
Route::get('/contact', [ContactController::class, 'index'])->middleware(['auth:sanctum', 'billing.access:staff']);

// Dashboard Statistics (Admin)
Route::get('/dashboard/stats', [DashboardController::class, 'stats'])->middleware(['auth:sanctum', 'billing.access:staff']);

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
