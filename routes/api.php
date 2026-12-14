<?php

use App\Http\Controllers\OrderController;
use App\Http\Middleware\AuthenticateOrdersApi;
use Illuminate\Support\Facades\Route;

Route::middleware(AuthenticateOrdersApi::class)->group(function (): void {
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
});
