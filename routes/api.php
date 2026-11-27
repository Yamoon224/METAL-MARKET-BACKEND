<?php

use App\Modules\Auth\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/up', fn () => response()->json(['status' => 'ok']));

Route::post('/auth/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->prefix('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);
    Route::put('/password', [AuthController::class, 'changePassword']);
});

require __DIR__.'/api/catalog.php';
require __DIR__.'/api/promotions.php';
require __DIR__.'/api/content.php';
require __DIR__.'/api/quotes.php';
require __DIR__.'/api/orders.php';
require __DIR__.'/api/reporting.php';
require __DIR__.'/api/staff.php';
require __DIR__.'/api/media.php';
