<?php

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\IncidentCommentController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\IncidentStatusController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/incidents', [IncidentController::class, 'index'])->name('incidents.index');
    Route::get('/incidents/create', [IncidentController::class, 'create'])->name('incidents.create');
    Route::post('/incidents', [IncidentController::class, 'store'])->name('incidents.store');
    Route::get('/incidents/{incident}', [IncidentController::class, 'show'])->whereNumber('incident')->name('incidents.show');
    Route::patch('/incidents/{incident}/status', [IncidentStatusController::class, 'update'])->whereNumber('incident')->name('incidents.status.update');
    Route::post('/incidents/{incident}/comments', [IncidentCommentController::class, 'store'])->whereNumber('incident')->name('incidents.comments.store');
    Route::get('/incidents/{incident}/attachments/{attachment}', [AttachmentController::class, 'show'])
        ->whereNumber('incident')->whereNumber('attachment')->name('incidents.attachments.show');
});
