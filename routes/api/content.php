<?php

use App\Modules\Content\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Modules\Content\Http\Controllers\SettingController;
use Illuminate\Support\Facades\Route;

Route::get('/settings/public', [SettingController::class, 'index']);

Route::middleware(['auth:sanctum', 'role:admin|manager'])->prefix('admin')->group(function () {
    Route::get('/settings', [AdminSettingController::class, 'index']);
    Route::put('/settings', [AdminSettingController::class, 'update']);
});
