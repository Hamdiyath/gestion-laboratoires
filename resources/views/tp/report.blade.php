@extends('layouts.app')

@section('title', 'Rapport de séance')

@section('content')
{{-- Données d'exemple, à remplacer par celles du contrôleur --}}
<h1 class="text-2xl font-bold text-[#0e3b2e]">Rapport de séance</h1>
<p class="mb-4 text-slate-500">TP-2026-0002 · Mesures électriques · 29/12/2026</p>
<form class="max-w-4xl rounded-xl border border-slate-200 bg-white p-5">
        <label class="block text-xs text-slate-500 ">Matériels réellement utilisés
            <select name="equipment_ids[]" multiple class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900"><option>Oscilloscope</option><option>Multimètre</option></select>
        </label>
    <h2 class="mb-2 mt-5 font-bold text-[#0e3b2e]">Quantités consommées</h2>
    <div class="grid gap-4 md:grid-cols-2">
        <label class="block text-xs text-slate-500 ">Fil électrique (rouleaux)
            <input type="number" name="consumables[1]" class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900" min="0" step="0.01">
        </label>
        <label class="block text-xs text-slate-500 ">Étain de soudure (kg)
            <input type="number" name="consumables[2]" class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900" min="0" step="0.01">
        </label>
    </div>
    <div class="mt-4">
        <label class="block text-xs text-slate-500 ">Incidents constatés
            <select name="incident_ids[]" multiple class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900"><option>INC-2026-0001 · Oscilloscope</option></select>
        </label>
    </div>
    <div class="mt-4">
        <label class="block text-xs text-slate-500 ">Observations *
            <textarea name="content" rows="4" required class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900"></textarea>
        </label>
    </div>
    <div class="mt-5 flex gap-3">
        <button type="button" class="rounded-lg bg-[#12805c] px-5 py-2 font-bold text-white">Enregistrer le rapport</button>
        <a href="{{ url('/tp-sessions') }}" class="rounded-lg border border-slate-300 px-5 py-2 text-slate-600">Annuler</a>
    </div>
</form>
@endsection
