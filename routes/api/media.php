<?php

use App\Modules\Media\Http\Controllers\ImageController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'role:admin|manager'])->prefix('admin')->group(function () {
    Route::post('/media/images', [ImageController::class, 'store']);
});
