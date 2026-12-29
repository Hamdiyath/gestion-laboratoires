<?php

use Illuminate\Support\Facades\Route;

// Valeurs d'exemple, à remplacer par les contrôleurs
Route::view('/admin/laboratories/edit', 'admin.laboratories.create', ['values' => ['name' => 'Labo Élec 1', 'code' => 'LAB-EL1', 'location' => 'Bâtiment A', 'department_id' => 'Génie Électrique', 'user_ids' => ['Hounkpatin Koffi']]]);
