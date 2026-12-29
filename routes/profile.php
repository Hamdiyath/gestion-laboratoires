<?php

use App\Http\Controllers\Auth\AccountPasswordController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')
    ->prefix('account')
    ->name('account.')
    ->controller(AccountPasswordController::class)
    ->group(function () {
        Route::get('/password', 'edit')->name('password.edit');
        Route::put('/password', 'update')->middleware('throttle:5,1')->name('password.update');
    });
