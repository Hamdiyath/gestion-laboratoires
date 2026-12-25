<?php

use Illuminate\Support\Facades\Route;

// Valeurs d'exemple, à remplacer par les contrôleurs
Route::view('/admin/users/edit', 'admin.users.create', ['values' => ['name' => 'Dossou', 'first_name' => 'Afi', 'email' => 'a.dossou@example.com', 'roles' => ['department_head', 'teacher'], 'department_id' => 'Génie Électrique']]);
Route::view('/admin/departments/edit', 'admin.departments.create', ['values' => ['name' => 'Génie Électrique', 'code' => 'GEI', 'head_id' => 'Dossou Afi']]);
Route::view('/admin/programs/edit', 'admin.programs.create', ['values' => ['name' => 'Informatique et Télécommunication', 'code' => 'GEI-IT', 'department_id' => 'Génie Électrique', 'responsible_ids' => ['Agossou Sena']]]);
Route::view('/admin/laboratories/edit', 'admin.laboratories.create', ['values' => ['name' => 'Labo Élec 1', 'code' => 'LAB-EL1', 'location' => 'Bâtiment A', 'department_id' => 'Génie Électrique', 'user_ids' => ['Hounkpatin Koffi']]]);
Route::view('/tp-sessions/edit', 'tp.create', ['values' => ['title' => 'Circuits logiques', 'objective' => 'Câbler des portes logiques', 'laboratory_id' => 'Labo Élec 1', 'filiere_id' => 'GEI-IT', 'classe_id' => 'GEI-IT 3', 'expected_students' => 25, 'date' => '2026-12-28', 'start_time' => '08:00', 'end_time' => '10:00']]);
