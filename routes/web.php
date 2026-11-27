<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');
Route::view('/docs', 'docs');
Route::get('/openapi.json', fn () => response()->json(config('openapi')));
