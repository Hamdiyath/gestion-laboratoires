<?php

use App\Http\Controllers\Tp\TpSessionController;
use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Support\Facades\Route;

$role = EnsureUserHasRole::class;

Route::middleware(['auth', $role.':department_head,laboratory_head,teacher,class_head'])->group(function () {
    Route::get('/tp-sessions', [TpSessionController::class, 'index'])->name('tp-sessions.index');
    Route::view('/tp-sessions/history', 'tp.history')->name('tp-sessions.history');
});

Route::middleware(['auth', $role.':teacher'])->group(function () {
    Route::get('/tp-sessions/create', [TpSessionController::class, 'create'])->name('tp-sessions.create');
    Route::post('/tp-sessions', [TpSessionController::class, 'store'])->name('tp-sessions.store');
    Route::view('/tp-sessions/report', 'tp.report')->name('tp-sessions.report');
});
