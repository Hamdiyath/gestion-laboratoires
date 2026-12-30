<?php

use App\Http\Controllers\Auth\ApiAuthController;
use App\Http\Controllers\Referentials\UnitController;
use Illuminate\Support\Facades\Route;

// Connexion : même limitation de débit que le web.
Route::post('/login', [ApiAuthController::class, 'login'])->middleware('throttle:login')->name('api.login');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [ApiAuthController::class, 'me'])->name('api.me');
    Route::post('/logout', [ApiAuthController::class, 'logout'])->name('api.logout');
    Route::get('/units', [UnitController::class, 'index'])->name('units.index');

    // Écriture des unités : administrateur technique.
    Route::middleware('role:technical_admin')->group(function () {
        Route::post('/units', [UnitController::class, 'store'])->name('units.store');
        Route::put('/units/{unit}', [UnitController::class, 'update'])->name('units.update');
        Route::patch('/units/{unit}/status', [UnitController::class, 'status'])->name('units.status');
    });
});
