<?php

use Illuminate\Support\Facades\Route;

Route::view('/tp-sessions', 'tp.index')->name('tp-sessions.index');
Route::view('/tp-sessions/create', 'tp.create')->name('tp-sessions.create');
Route::view('/tp-sessions/report', 'tp.report')->name('tp-sessions.report');
Route::view('/tp-sessions/history', 'tp.history')->name('tp-sessions.history');
