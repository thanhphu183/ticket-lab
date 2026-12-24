<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\VnPayController;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// Readiness: can this instance serve traffic? (Liveness is /up, which skips the dependencies.)
Route::get('ready', function () {
    DB::select('select 1');
    Cache::get('ready');

    return response()->json(['status' => 'ready']);
});

Route::get('events', [EventController::class, 'index']);
Route::get('events/{slug}', [EventController::class, 'show']);

// Session cookie and forgery protection. Everything else stays stateless.
Route::middleware('web')->group(function () {
    Route::get('auth/me', [AuthController::class, 'me']);
    Route::post('auth/register', [AuthController::class, 'register'])->middleware('throttle:register');
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('auth/logout', [AuthController::class, 'logout']);

    Route::post('orders', [OrderController::class, 'store'])->middleware('throttle:orders');
    Route::get('my/orders', [OrderController::class, 'mine'])->middleware('auth');
});

// The order page polls every 3 seconds, so this leaves room for several open tabs.
Route::middleware('throttle:order-page')->group(function () {
    Route::get('orders/{order}', [OrderController::class, 'show']);
    Route::post('orders/{order}/pay', [OrderController::class, 'pay']);
});

Route::get('payments/vnpay/ipn', [VnPayController::class, 'ipn']);

if (config('vnpay.simulator')) {
    Route::get('dev/vnpay', [VnPayController::class, 'simulator']);
    Route::post('dev/vnpay', [VnPayController::class, 'simulate']);
}
