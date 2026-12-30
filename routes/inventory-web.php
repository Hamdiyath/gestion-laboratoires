<?php

use App\Http\Controllers\Inventory\CategoryPageController;
use App\Http\Controllers\Inventory\ConsumablePageController;
use App\Http\Controllers\Inventory\EquipmentPageController;
use App\Http\Controllers\Inventory\ExcelPageController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('inventory')->name('inventory.')->group(function () {
    Route::get('/categories', [CategoryPageController::class, 'index'])->name('categories.index');
    Route::post('/categories', [CategoryPageController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [CategoryPageController::class, 'update'])->whereNumber('category')->name('categories.update');
    Route::post('/categories/{category}/deactivate', [CategoryPageController::class, 'deactivate'])->whereNumber('category')->name('categories.deactivate');

    Route::get('/equipment', [EquipmentPageController::class, 'index'])->name('equipment.index');
    Route::get('/equipment/create', [EquipmentPageController::class, 'create'])->name('equipment.create');
    Route::post('/equipment', [EquipmentPageController::class, 'store'])->name('equipment.store');
    Route::get('/equipment/{equipment}', [EquipmentPageController::class, 'show'])->whereNumber('equipment')->name('equipment.show');
    Route::get('/equipment/{equipment}/edit', [EquipmentPageController::class, 'edit'])->whereNumber('equipment')->name('equipment.edit');
    Route::put('/equipment/{equipment}', [EquipmentPageController::class, 'update'])->whereNumber('equipment')->name('equipment.update');
    Route::post('/equipment/{equipment}/retire', [EquipmentPageController::class, 'retire'])->whereNumber('equipment')->name('equipment.retire');

    Route::get('/consumables', [ConsumablePageController::class, 'index'])->name('consumables.index');
    Route::get('/consumables/create', [ConsumablePageController::class, 'create'])->name('consumables.create');
    Route::post('/consumables', [ConsumablePageController::class, 'store'])->name('consumables.store');
    Route::get('/consumables/{consumable}', [ConsumablePageController::class, 'show'])->whereNumber('consumable')->name('consumables.show');
    Route::get('/consumables/{consumable}/edit', [ConsumablePageController::class, 'edit'])->whereNumber('consumable')->name('consumables.edit');
    Route::put('/consumables/{consumable}', [ConsumablePageController::class, 'update'])->whereNumber('consumable')->name('consumables.update');
    Route::post('/consumables/{consumable}/movements', [ConsumablePageController::class, 'move'])->whereNumber('consumable')->name('consumables.movements.store');

    Route::get('/excel', [ExcelPageController::class, 'index'])->name('excel.index');
    Route::get('/excel/template/{type}', [ExcelPageController::class, 'template'])
        ->whereIn('type', ['equipment', 'consumables'])->name('excel.template');
    Route::get('/excel/export/{type}', [ExcelPageController::class, 'export'])
        ->whereIn('type', ['equipment', 'consumables'])->name('excel.export');
    Route::post('/excel/import/{type}', [ExcelPageController::class, 'import'])
        ->whereIn('type', ['equipment', 'consumables'])->name('excel.import');
});
