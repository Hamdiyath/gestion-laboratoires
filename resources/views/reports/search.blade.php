@extends('layouts.app')

@section('title', 'Consultation')

@section('content')
{{-- Données d'exemple, à remplacer par celles du contrôleur --}}
<h1 class="mb-4 text-2xl font-bold text-[#0e3b2e]">Consultation par période</h1>
<form class="mb-4 flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-5">
    <label class="text-xs text-slate-500">Du <input type="date" name="from" class="mt-1 block rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900"></label>
    <label class="text-xs text-slate-500">Au <input type="date" name="to" class="mt-1 block rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900"></label>
    <select name="module" aria-label="Module" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900"><option value="">Module</option><option value="equipment">Matériels ajoutés</option><option value="consumables">Consommables utilisés</option><option value="tp_sessions">TP réalisés</option><option value="incidents">Incidents signalés</option></select>
    <select name="laboratory_id" aria-label="Laboratoire" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900"><option value="">Laboratoire</option></select>
    <select name="filiere_id" aria-label="Filière" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900"><option value="">Filière</option></select>
    <select name="classe_id" aria-label="Classe" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900"><option value="">Classe</option></select>
    <select name="status" aria-label="État ou type" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900"><option value="">État ou type</option></select>
    <button class="rounded-lg border border-[#12805c] bg-white px-5 py-2 font-bold text-[#12805c] focus:bg-[#12805c] focus:text-white active:bg-[#12805c] active:text-white">Rechercher</button>
    <button type="button" class="rounded-lg border border-[#12805c] bg-white px-5 py-2 font-bold text-[#12805c] focus:bg-[#12805c] focus:text-white active:bg-[#12805c] active:text-white">Exporter Excel</button>
    <button type="button" class="rounded-lg border border-[#12805c] bg-white px-5 py-2 font-bold text-[#12805c] focus:bg-[#12805c] focus:text-white active:bg-[#12805c] active:text-white">Exporter PDF</button>
</form>
<p class="mb-2 text-slate-500">2 éléments trouvés</p>
<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white p-5">
    <table class="w-full text-left">
        <thead class="bg-[#f4f7f5] text-xs text-slate-500"><tr><th class="px-3 py-2">Code</th><th class="px-3 py-2">Désignation</th><th class="px-3 py-2">Laboratoire</th><th class="px-3 py-2">Date</th></tr></thead>
        <tbody>
            <tr class="border-b border-slate-100"><td class="px-3 py-3">TP-2026-0000</td><td class="px-3 py-3">Réseaux locaux</td><td class="px-3 py-3">Labo Réseau</td><td class="px-3 py-3">18/12/2026</td></tr>
            <tr class="border-b border-slate-100"><td class="px-3 py-3">TP-2026-0001</td><td class="px-3 py-3">Circuits logiques</td><td class="px-3 py-3">Labo Élec 1</td><td class="px-3 py-3">21/12/2026</td></tr>
        </tbody>
    </table>
</div>
@endsection
