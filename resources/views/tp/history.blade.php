@extends('layouts.app')

@section('title', 'Historique des TP')

@section('content')
{{-- Données d'exemple, à remplacer par celles du contrôleur --}}
<h1 class="mb-4 text-2xl font-bold text-[#0e3b2e]">Historique des travaux pratiques</h1>
<form class="mb-4 flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-5">
    <label class="text-xs text-slate-500">Du <input type="date" name="from" class="mt-1 block rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900"></label>
    <label class="text-xs text-slate-500">Au <input type="date" name="to" class="mt-1 block rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900"></label>
    <button class="rounded-lg border border-[#12805c] bg-white px-5 py-2 font-bold text-[#12805c] focus:bg-[#12805c] focus:text-white active:bg-[#12805c] active:text-white">Rechercher</button>
    <button type="button" class="rounded-lg border border-[#12805c] bg-white px-5 py-2 font-bold text-[#12805c] focus:bg-[#12805c] focus:text-white active:bg-[#12805c] active:text-white">Exporter Excel</button>
    <button type="button" class="rounded-lg border border-[#12805c] bg-white px-5 py-2 font-bold text-[#12805c] focus:bg-[#12805c] focus:text-white active:bg-[#12805c] active:text-white">Exporter PDF</button>
</form>
<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white p-5">
    <table class="w-full text-left">
        <thead class="bg-[#f4f7f5] text-xs text-slate-500"><tr><th class="px-3 py-2">Code</th><th class="px-3 py-2">Intitulé</th><th class="px-3 py-2">Professeur</th><th class="px-3 py-2">Laboratoire</th><th class="px-3 py-2">Filière</th><th class="px-3 py-2">Date</th><th class="px-3 py-2">Matériels</th><th class="px-3 py-2">Consommables</th><th class="px-3 py-2">État</th></tr></thead>
        <tbody>
            <tr class="border-b border-slate-100"><td class="px-3 py-3">TP-2026-0000</td><td class="px-3 py-3">Réseaux locaux</td><td class="px-3 py-3">Dr Kpossou</td><td class="px-3 py-3">Labo Réseau</td><td class="px-3 py-3">GEI-IT</td><td class="px-3 py-3">18/12/2026</td><td class="px-3 py-3">Switch</td><td class="px-3 py-3">Câble RJ45 : 12 m</td><td class="px-3 py-3">Réalisée</td></tr>
        </tbody>
    </table>
</div>
@endsection
