<?php

use Illuminate\Support\Facades\Route;

Route::view('/admin/departments', 'admin.departments.index')->name('admin.departments.index');
Route::view('/admin/departments/create', 'admin.departments.create')->name('admin.departments.create');
Route::view('/admin/filieres', 'admin.filieres.index')->name('admin.filieres.index');
Route::view('/admin/filieres/create', 'admin.filieres.create')->name('admin.filieres.create');
Route::view('/admin/laboratories', 'admin.laboratories.index')->name('admin.laboratories.index');
Route::view('/admin/laboratories/create', 'admin.laboratories.create')->name('admin.laboratories.create');

Route::view('/admin/classes', 'admin.classes.index')->name('admin.classes.index');
Route::view('/admin/classes/create', 'admin.classes.create')->name('admin.classes.create');
Route::view('/admin/classes/edit', 'admin.classes.create', ['values' => ['name' => 'GEI-IT 3', 'code' => 'GEI-IT-3', 'filiere_id' => 'Informatique et Télécommunication', 'level' => 'Licence 3']]);
