<?php

use App\Http\Controllers\Referentials\LaboratoryController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:technical_admin,department_head,laboratory_head'])
    ->prefix('admin/laboratories')
    ->name('admin.laboratories.')
    ->controller(LaboratoryController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{laboratory}/edit', 'edit')->name('edit')->whereNumber('laboratory');
        Route::put('/{laboratory}', 'update')->name('update')->whereNumber('laboratory');
        Route::patch('/{laboratory}/status', 'status')->name('status')->whereNumber('laboratory');
    });
