<?php

use App\Http\Controllers\Api\EquipmentIncidentController;
use App\Http\Controllers\Api\IncidentCommentController;
use App\Http\Controllers\Api\IncidentController;
use App\Http\Controllers\Api\IncidentStatusController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->prefix('incidents')->name('api.incidents.')->group(function () {
    Route::get('/', [IncidentController::class, 'index'])->name('index');
    Route::post('/', [IncidentController::class, 'store'])->name('store');
    Route::get('/{incident}', [IncidentController::class, 'show'])->whereNumber('incident')->name('show');
    Route::patch('/{incident}/status', [IncidentStatusController::class, 'update'])->whereNumber('incident')->name('status.update');
    Route::post('/{incident}/comments', [IncidentCommentController::class, 'store'])->whereNumber('incident')->name('comments.store');
});

Route::middleware('auth:sanctum')
    ->get('/equipment/{equipment}/incidents', [EquipmentIncidentController::class, 'index'])
    ->whereNumber('equipment')
    ->name('api.equipment.incidents.index');
