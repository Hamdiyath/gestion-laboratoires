<?php

use Illuminate\Support\Facades\Route;

Route::view('/search', 'reports.search')->name('search');
Route::view('/reports/needs', 'reports.needs')->name('reports.needs');
Route::view('/admin/audit-logs', 'reports.audit-logs')->name('admin.audit-logs');
