<?php

use App\Http\Controllers\Tp\TpEditController;
use App\Http\Controllers\Tp\TpReportController;
use App\Http\Controllers\Tp\TpSessionController;
use App\Http\Controllers\Tp\TpStatusController;
use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Support\Facades\Route;

$role = EnsureUserHasRole::class;

Route::middleware(['auth', $role.':department_head,laboratory_head,teacher,class_head'])->group(function () {
    Route::get('/tp-sessions', [TpSessionController::class, 'index'])->name('tp-sessions.index');
    Route::get('/tp-sessions/history', [TpSessionController::class, 'history'])->name('tp-sessions.history');
    Route::get('/tp-sessions/history/export', [TpSessionController::class, 'export'])->name('tp-sessions.history.export');
});

Route::middleware(['auth', $role.':teacher'])->group(function () {
    Route::get('/tp-sessions/create', [TpSessionController::class, 'create'])->name('tp-sessions.create');
    Route::post('/tp-sessions', [TpSessionController::class, 'store'])->name('tp-sessions.store');
    Route::get('/tp-sessions/{tpSession}/report', [TpReportController::class, 'create'])->name('tp-sessions.report');
    Route::post('/tp-sessions/{tpSession}/report', [TpReportController::class, 'store'])->name('tp-sessions.report.store');
});

Route::post('/tp-sessions/{tpSession}/approval', [TpStatusController::class, 'approve'])
    ->middleware(['auth', $role.':department_head,laboratory_head'])->name('tp-sessions.approval');
Route::post('/tp-sessions/{tpSession}/cancel', [TpStatusController::class, 'cancel'])
    ->middleware(['auth', $role.':department_head,laboratory_head,teacher'])->name('tp-sessions.cancel');

Route::middleware(['auth', $role.':teacher'])->group(function () {
    Route::get('/tp-sessions/{tpSession}/edit', [TpEditController::class, 'edit'])->name('tp-sessions.edit');
    Route::put('/tp-sessions/{tpSession}', [TpEditController::class, 'update'])->name('tp-sessions.update');
    Route::get('/tp-sessions/{tpSession}/duplicate', [TpEditController::class, 'duplicate'])->name('tp-sessions.duplicate');
});
