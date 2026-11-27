<?php

use App\Modules\Quotes\Http\Controllers\Admin\QuoteRequestController as AdminQuoteRequestController;
use App\Modules\Quotes\Http\Controllers\QuoteRequestController;
use Illuminate\Support\Facades\Route;

Route::post('/quote-requests', [QuoteRequestController::class, 'store']);

Route::middleware(['auth:sanctum', 'role:admin|manager'])->prefix('admin')->group(function () {
    Route::get('/quote-requests', [AdminQuoteRequestController::class, 'index']);
    Route::get('/quote-requests/{quoteRequest}', [AdminQuoteRequestController::class, 'show']);
    Route::patch('/quote-requests/{quoteRequest}/status', [AdminQuoteRequestController::class, 'updateStatus']);
});
