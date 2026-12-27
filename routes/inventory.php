<?php

use App\Http\Controllers\Inventory\CategoryController;
use App\Http\Controllers\Inventory\ConsumableController;
use App\Http\Controllers\Inventory\EquipmentController;
use App\Http\Controllers\Inventory\ExcelController;
use App\Http\Controllers\Inventory\ReportController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('categories', CategoryController::class)->except('show');

    Route::apiResource('equipment', EquipmentController::class)
        ->parameters(['equipment' => 'equipment']);
    Route::post('equipment/{equipment}/photo', [EquipmentController::class, 'photo']);

    Route::apiResource('consumables', ConsumableController::class);
    Route::get('consumables/{consumable}/movements', [ConsumableController::class, 'movements']);
    Route::post('consumables/{consumable}/movements', [ConsumableController::class, 'move']);

    Route::get('inventory/template/{type}', [ExcelController::class, 'template']);
    Route::post('inventory/import/{type}', [ExcelController::class, 'import']);
    Route::get('inventory/export/equipment/{equipment}', [ExcelController::class, 'sheet']);
    Route::get('inventory/export/{type}', [ExcelController::class, 'export']);

    Route::get('inventory/reports/added', [ReportController::class, 'added']);
    Route::get('inventory/reports/usage', [ReportController::class, 'usage']);
    Route::get('inventory/alerts', [ReportController::class, 'alerts']);
    Route::get('inventory/needs', [ReportController::class, 'needs']);
});
