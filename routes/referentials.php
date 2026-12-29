<?php

use App\Http\Controllers\Referentials\ClasseController;
use App\Http\Controllers\Referentials\DepartmentController;
use App\Http\Controllers\Referentials\FiliereController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:technical_admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        $resources = [
            'departments' => [DepartmentController::class, 'department'],
            'filieres' => [FiliereController::class, 'filiere'],
            'classes' => [ClasseController::class, 'classe'],
        ];

        foreach ($resources as $path => [$controller, $parameter]) {
            Route::controller($controller)
                ->prefix($path)
                ->name($path.'.')
                ->group(function () use ($parameter) {
                    Route::get('/', 'index')->name('index');
                    Route::get('/create', 'create')->name('create');
                    Route::post('/', 'store')->name('store');
                    Route::get('/{'.$parameter.'}/edit', 'edit')->name('edit')->whereNumber($parameter);
                    Route::put('/{'.$parameter.'}', 'update')->name('update')->whereNumber($parameter);
                    Route::patch('/{'.$parameter.'}/status', 'status')->name('status')->whereNumber($parameter);
                });
        }
    });
