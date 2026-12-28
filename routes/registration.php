<?php

use App\Http\Controllers\Registration\RegistrationController;
use App\Http\Controllers\Registration\RegistryImportController;
use Illuminate\Support\Facades\Route;

// Import de la liste officielle (administrateur technique).
Route::middleware(['auth', 'role:technical_admin'])->group(function () {
    Route::get('/admin/registry/import', [RegistryImportController::class, 'create'])->name('admin.registry.create');
    Route::post('/admin/registry/import', [RegistryImportController::class, 'store'])->name('admin.registry.store');
});

// Auto-inscription (visiteurs), avec limitation du débit.
Route::middleware('guest')->controller(RegistrationController::class)->group(function () {
    Route::get('/inscription', 'create')->name('registration.create');
    Route::post('/inscription', 'sendCode')->middleware('throttle:5,1')->name('registration.send');
    Route::get('/inscription/code', 'verify')->name('registration.verify');
    Route::post('/inscription/code', 'store')->middleware('throttle:10,1')->name('registration.store');
});
