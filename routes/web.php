<?php

use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\ConsumableController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\EquipmentPhotoController;
use App\Http\Controllers\IncidentCommentController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\IncidentStatusController;
use App\Http\Controllers\InventoryExportController;
use App\Http\Controllers\InventoryImportController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');

    Route::redirect('/', '/equipment');

    // Declared before the resources so "export" is not read as an id.
    Route::get('/equipment/export', [InventoryExportController::class, 'equipment'])->name('equipment.export');
    Route::get('/consumables/export', [InventoryExportController::class, 'consumables'])->name('consumables.export');
    Route::get('/inventory/templates/{kind}', [InventoryExportController::class, 'template'])->name('inventory.template');

    Route::resource('equipment', EquipmentController::class)->except(['destroy']);
    Route::get('/equipment/{equipment}/photo', [EquipmentPhotoController::class, 'show'])->name('equipment.photo');
    Route::resource('consumables', ConsumableController::class)->except(['show', 'destroy']);

    Route::get('/inventory/import', [InventoryImportController::class, 'create'])->name('inventory.import.create');
    Route::post('/inventory/import', [InventoryImportController::class, 'store'])->name('inventory.import.store');
    Route::get('/inventory/import/preview', [InventoryImportController::class, 'preview'])->name('inventory.import.preview');
    Route::post('/inventory/import/confirm', [InventoryImportController::class, 'confirm'])->name('inventory.import.confirm');
    Route::delete('/inventory/import/preview', [InventoryImportController::class, 'destroy'])->name('inventory.import.destroy');

    Route::resource('incidents', IncidentController::class)->only(['index', 'create', 'store', 'show']);
    Route::patch('/incidents/{incident}/status', [IncidentStatusController::class, 'update'])->name('incidents.status.update');
    Route::post('/incidents/{incident}/comments', [IncidentCommentController::class, 'store'])->name('incidents.comments.store');
});
