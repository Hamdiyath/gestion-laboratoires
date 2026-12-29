<?php

use Illuminate\Support\Facades\Route;

Route::view('/search', 'reports.search')->name('search');
Route::view('/reports/needs', 'reports.needs')->name('reports.needs');
Route::get('/admin/audit-logs', [\App\Http\Controllers\Audit\AuditLogController::class, 'index'])->defaults('view', 'reports.audit-logs')->middleware(['auth', 'role:technical_admin'])->name('admin.audit-logs');
