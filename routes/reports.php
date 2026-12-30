<?php

use App\Http\Controllers\Reports\NeedsController;
use App\Http\Controllers\Reports\SearchController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:department_head,laboratory_head,teacher,class_head'])->group(function () {
    Route::get('/search', SearchController::class)->name('search');
});

Route::middleware(['auth', 'role:department_head,laboratory_head'])->group(function () {
    Route::get('/reports/needs', NeedsController::class)->name('reports.needs');
});

Route::get('/admin/audit-logs', [\App\Http\Controllers\Audit\AuditLogController::class, 'index'])->defaults('view', 'reports.audit-logs')->middleware(['auth', 'role:technical_admin'])->name('admin.audit-logs');
