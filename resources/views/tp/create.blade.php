@extends('layouts.app')

@section('title', 'Programmer un TP')

@section('content')
{{-- Données d'exemple, à remplacer par celles du contrôleur --}}
<h1 class="mb-4 text-2xl font-bold text-[#0e3b2e]">Programmer un TP</h1>
<form class="max-w-4xl rounded-xl border border-slate-200 bg-white p-5">
    <div class="grid gap-4 md:grid-cols-2">
        <label class="block text-xs text-slate-500 ">Intitulé *
            <input type="text" name="title" required class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900">
        </label>
        <label class="block text-xs text-slate-500 ">Objectif pédagogique *
            <input type="text" name="objective" required class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900">
        </label>
        <label class="block text-xs text-slate-500 ">Laboratoire *
            <select name="laboratory_id" required class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900"><option value="">Choisir</option><option>Labo Élec 1</option><option>Labo Élec 2</option></select>
        </label>
        <label class="block text-xs text-slate-500 ">Filière *
            <select name="filiere_id" required class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900"><option value="">Choisir</option><option>GEI-IT</option><option>GEI-EE</option></select>
        </label>
        <label class="block text-xs text-slate-500 ">Classe *
            <select name="classe_id" required class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900"><option value="">Choisir</option><option>GEI-IT 3</option><option>GEI-EE 3</option></select>
        </label>
        <label class="block text-xs text-slate-500 ">Nombre d’étudiants *
            <input type="number" name="expected_students" required class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900">
        </label>
        <label class="block text-xs text-slate-500 ">Date *
            <input type="date" name="date" required class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900">
        </label>
        <div class="grid grid-cols-2 gap-3">
        <label class="block text-xs text-slate-500 ">Début *
            <input type="time" name="start_time" required class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900">
        </label>
        <label class="block text-xs text-slate-500 ">Fin *
            <input type="time" name="end_time" required class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900">
        </label>
        </div>
        <label class="block text-xs text-slate-500 md:col-span-2">Matériels prévus
            <select name="equipment_ids[]" multiple class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900"><option>Oscilloscope</option><option>Multimètre</option></select>
        </label>
    </div>
    <h2 class="mb-2 mt-5 font-bold text-[#0e3b2e]">Consommables prévus (quantités)</h2>
    <div class="grid gap-4 md:grid-cols-2">
        <label class="block text-xs text-slate-500 ">Fil électrique (rouleaux)
            <input type="number" name="consumables[1]" class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900" min="0" step="0.01">
        </label>
        <label class="block text-xs text-slate-500 ">Étain de soudure (kg)
            <input type="number" name="consumables[2]" class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900" min="0" step="0.01">
        </label>
    </div>
    <div class="mt-5 flex gap-3">
        <button type="button" class="rounded-lg bg-[#12805c] px-5 py-2 font-bold text-white">Programmer</button>
        <a href="{{ url('/tp-sessions') }}" class="rounded-lg border border-slate-300 px-5 py-2 text-slate-600">Annuler</a>
    </div>
</form>
@endsection
