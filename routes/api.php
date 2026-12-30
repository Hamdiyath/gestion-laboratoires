<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

require __DIR__.'/inventory.php';
require __DIR__.'/incidents-api.php';
require __DIR__.'/api_access.php';
