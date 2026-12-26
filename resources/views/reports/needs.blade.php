@extends('layouts.app')

@section('title', 'États de besoins')

@section('content')
{{-- Données d'exemple, à remplacer par celles du contrôleur --}}
<h1 class="mb-4 text-2xl font-bold text-[#0e3b2e]">État des besoins</h1>
<form class="mb-4 flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-5">
    <select name="laboratory_id" aria-label="Tous mes laboratoires" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900"><option value="">Tous mes laboratoires</option></select>
    <button class="rounded-lg border border-[#12805c] bg-white px-5 py-2 font-bold text-[#12805c] focus:bg-[#12805c] focus:text-white active:bg-[#12805c] active:text-white">Afficher</button>
    <button type="button" class="rounded-lg border border-[#12805c] bg-white px-5 py-2 font-bold text-[#12805c] focus:bg-[#12805c] focus:text-white active:bg-[#12805c] active:text-white">Exporter Excel</button>
    <button type="button" class="rounded-lg border border-[#12805c] bg-white px-5 py-2 font-bold text-[#12805c] focus:bg-[#12805c] focus:text-white active:bg-[#12805c] active:text-white">Exporter PDF</button>
</form>
<h2 class="mb-2 mt-5 text-base font-bold text-[#0e3b2e]">Stocks faibles et ruptures</h2>
<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white p-5">
    <table class="w-full text-left">
        <thead class="bg-[#f4f7f5] text-xs text-slate-500"><tr><th class="px-3 py-2">Consommable</th><th class="px-3 py-2">Stock</th><th class="px-3 py-2">Seuil</th></tr></thead>
        <tbody>
            <tr class="border-b border-slate-100"><td class="px-3 py-3">Fil électrique</td><td class="px-3 py-3">2 rouleaux</td><td class="px-3 py-3">5 rouleaux</td></tr>
            <tr class="border-b border-slate-100"><td class="px-3 py-3">Gants</td><td class="px-3 py-3">0 pièce</td><td class="px-3 py-3">10 pièces</td></tr>
        </tbody>
    </table>
</div>
<h2 class="mb-2 mt-5 text-base font-bold text-[#0e3b2e]">Proches de la péremption</h2>
<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white p-5">
    <table class="w-full text-left">
        <thead class="bg-[#f4f7f5] text-xs text-slate-500"><tr><th class="px-3 py-2">Consommable</th><th class="px-3 py-2">Stock</th><th class="px-3 py-2">Péremption</th></tr></thead>
        <tbody>
            <tr class="border-b border-slate-100"><td class="px-3 py-3">Alcool isopropylique</td><td class="px-3 py-3">6 litres</td><td class="px-3 py-3">14/01/2027</td></tr>
        </tbody>
    </table>
</div>
<h2 class="mb-2 mt-5 text-base font-bold text-[#0e3b2e]">Matériels hors service</h2>
<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white p-5">
    <table class="w-full text-left">
        <thead class="bg-[#f4f7f5] text-xs text-slate-500"><tr><th class="px-3 py-2">Code</th><th class="px-3 py-2">Matériel</th><th class="px-3 py-2">État</th></tr></thead>
        <tbody>
            <tr class="border-b border-slate-100"><td class="px-3 py-3">EQ-0012</td><td class="px-3 py-3">Oscilloscope</td><td class="px-3 py-3">En panne</td></tr>
        </tbody>
    </table>
</div>
<h2 class="mb-2 mt-5 text-base font-bold text-[#0e3b2e]">Incidents non résolus</h2>
<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white p-5">
    <table class="w-full text-left">
        <thead class="bg-[#f4f7f5] text-xs text-slate-500"><tr><th class="px-3 py-2">Code</th><th class="px-3 py-2">Matériel</th><th class="px-3 py-2">Ancienneté</th></tr></thead>
        <tbody>
            <tr class="border-b border-slate-100"><td class="px-3 py-3">INC-2026-0001</td><td class="px-3 py-3">Oscilloscope</td><td class="px-3 py-3">6 jours</td></tr>
        </tbody>
    </table>
</div>
@endsection
