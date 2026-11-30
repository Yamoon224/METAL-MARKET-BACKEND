<?php

use App\Modules\Orders\Http\Controllers\Admin\InvoiceController as AdminInvoiceController;
use App\Modules\Orders\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Modules\Orders\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

Route::post('/orders', [OrderController::class, 'store']);
Route::get('/orders/lookup', [OrderController::class, 'lookup'])->middleware('throttle:20,1');

Route::middleware(['auth:sanctum', 'role:admin|manager'])->prefix('admin')->group(function () {
    Route::get('/orders', [AdminOrderController::class, 'index']);
    Route::get('/orders/{order}', [AdminOrderController::class, 'show']);
    Route::patch('/orders/{order}/status', [AdminOrderController::class, 'updateStatus']);

    Route::post('/orders/{order}/invoice', [AdminInvoiceController::class, 'store']);
    Route::get('/invoices', [AdminInvoiceController::class, 'index']);
    Route::get('/invoices/{invoice}', [AdminInvoiceController::class, 'show']);
});
