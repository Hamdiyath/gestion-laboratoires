<?php

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\NewPasswordController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::view('/login', 'auth.login')->name('login');
Route::get('/dashboard', \App\Http\Controllers\Reports\DashboardController::class)->middleware('auth')->name('dashboard');
Route::middleware('auth')->group(base_path('routes/admin.php'));
Route::middleware('auth')->group(base_path('routes/tp.php'));
Route::middleware('auth')->group(base_path('routes/reports.php'));
Route::middleware('auth')->group(base_path('routes/edit.php'));
Route::post('/login', [LoginController::class, 'store'])->middleware(['guest', 'throttle:login'])->name('login.store');
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');
Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])
        ->middleware('throttle:password-link')->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])
        ->defaults('flow', 'reset')->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])
        ->defaults('flow', 'reset')->middleware('throttle:password-link')->name('password.update');

    Route::get('/invitation/{token}', [NewPasswordController::class, 'create'])
        ->defaults('flow', 'invitation')->name('invitation.show');
    Route::post('/invitation', [NewPasswordController::class, 'store'])
        ->defaults('flow', 'invitation')->middleware('throttle:password-link')->name('invitation.store');
});

require __DIR__.'/accounts.php';
require __DIR__.'/inventory-web.php';
require __DIR__.'/incidents.php';
require __DIR__.'/profile.php';
require __DIR__.'/registration.php';
require __DIR__.'/referentials.php';
