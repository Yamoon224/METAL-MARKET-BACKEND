<?php

use App\Modules\Promotions\Http\Controllers\Admin\BannerController as AdminBannerController;
use App\Modules\Promotions\Http\Controllers\Admin\FlashSaleController as AdminFlashSaleController;
use App\Modules\Promotions\Http\Controllers\BannerController;
use App\Modules\Promotions\Http\Controllers\FlashSaleController;
use Illuminate\Support\Facades\Route;

Route::get('/banners', [BannerController::class, 'index']);
Route::get('/flash-sales/active', [FlashSaleController::class, 'active']);

Route::middleware(['auth:sanctum', 'role:admin|manager'])->prefix('admin')->group(function () {
    Route::apiResource('banners', AdminBannerController::class)->except(['show']);
    Route::apiResource('flash-sales', AdminFlashSaleController::class)->except(['show']);
});
