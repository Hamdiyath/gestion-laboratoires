<?php

use App\Http\Controllers\Api\EquipmentIncidentController;
use App\Http\Controllers\Api\IncidentCommentController;
use App\Http\Controllers\Api\IncidentController;
use App\Http\Controllers\Api\IncidentStatusController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::apiResource('incidents', IncidentController::class)->only(['index', 'store', 'show'])->names('api.incidents');
    Route::patch('/incidents/{incident}/status', [IncidentStatusController::class, 'update'])->name('api.incidents.status.update');
    Route::post('/incidents/{incident}/comments', [IncidentCommentController::class, 'store'])->name('api.incidents.comments.store');
    Route::get('/equipment/{equipment}/incidents', [EquipmentIncidentController::class, 'index'])->name('api.equipment.incidents.index');
});
