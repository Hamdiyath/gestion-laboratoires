<?php

use App\Http\Controllers\Reports\AuditLogController;
use App\Http\Controllers\Reports\NeedsController;
use App\Http\Controllers\Reports\SearchController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:department_head,laboratory_head,teacher,class_head'])->group(function () {
    Route::get('/search', SearchController::class)->name('search');
});

Route::middleware(['auth', 'role:department_head,laboratory_head'])->group(function () {
    Route::get('/reports/needs', NeedsController::class)->name('reports.needs');
});

Route::middleware(['auth', 'role:technical_admin'])->group(function () {
    Route::get('/admin/audit-logs', AuditLogController::class)->name('admin.audit-logs');
});
