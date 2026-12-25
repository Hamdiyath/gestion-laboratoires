<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::view('/login', 'auth.login')->name('login');
Route::view('/dashboard', 'dashboard')->name('dashboard');
Route::view('/admin/users', 'admin.users.index')->name('admin.users.index');
Route::view('/admin/users/create', 'admin.users.create')->name('admin.users.create');
require __DIR__.'/admin.php';
require __DIR__.'/tp.php';
require __DIR__.'/reports.php';
require __DIR__.'/edit.php';
