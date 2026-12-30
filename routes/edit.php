<?php

use Illuminate\Support\Facades\Route;

// Valeurs d'exemple, à remplacer par les contrôleurs
Route::view('/tp-sessions/edit', 'tp.create', ['values' => ['title' => 'Circuits logiques', 'objective' => 'Câbler des portes logiques', 'laboratory_id' => 'Labo Élec 1', 'filiere_id' => 'GEI-IT', 'classe_id' => 'GEI-IT 3', 'expected_students' => 25, 'date' => '2026-12-28', 'start_time' => '08:00', 'end_time' => '10:00']]);
