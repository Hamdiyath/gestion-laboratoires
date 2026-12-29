<?php

use Illuminate\Support\Facades\Route;

Route::view('/admin/laboratories', 'admin.laboratories.index')->name('admin.laboratories.index');
Route::view('/admin/laboratories/create', 'admin.laboratories.create')->name('admin.laboratories.create');
