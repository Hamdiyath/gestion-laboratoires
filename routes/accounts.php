<?php

use App\Http\Controllers\Accounts\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:technical_admin'])
    ->prefix('admin/users')
    ->name('admin.users.')
    ->controller(UserController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{user}/edit', 'edit')->name('edit')->whereNumber('user');
        Route::put('/{user}', 'update')->name('update')->whereNumber('user');
        Route::patch('/{user}/status', 'status')->name('status')->whereNumber('user');
        Route::post('/{user}/invitation', 'invitation')->name('invitation')->whereNumber('user');
    });
