<?php

use Illuminate\Support\Facades\Route;

Route::view('/admin/departments', 'admin.departments.index')->name('admin.departments.index');
Route::view('/admin/departments/create', 'admin.departments.create')->name('admin.departments.create');
Route::view('/admin/programs', 'admin.programs.index')->name('admin.programs.index');
Route::view('/admin/programs/create', 'admin.programs.create')->name('admin.programs.create');
Route::view('/admin/laboratories', 'admin.laboratories.index')->name('admin.laboratories.index');
Route::view('/admin/laboratories/create', 'admin.laboratories.create')->name('admin.laboratories.create');
