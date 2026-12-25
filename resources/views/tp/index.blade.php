@extends('layouts.app')

@section('title', 'Travaux pratiques')

@section('content')
{{-- Données d'exemple, à remplacer par celles du contrôleur --}}
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl font-bold text-[#0e3b2e]">Planning des travaux pratiques</h1>
    <div class="flex gap-3">
        <a href="{{ url('/tp-sessions/history') }}" class="rounded-lg border border-[#12805c] px-5 py-2 font-bold text-[#12805c]">Historique</a>
        <a href="{{ url('/tp-sessions/create') }}" class="rounded-lg bg-[#12805c] px-5 py-2 font-bold text-white">Programmer un TP</a>
    </div>
</div>
<form class="mb-4 flex flex-wrap gap-3 rounded-xl border border-slate-200 bg-white p-5">
    <select name="period" aria-label="Vue" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900"><option value="day">Jour</option><option value="week" selected>Semaine</option><option value="month">Mois</option></select>
    <input type="date" name="date" aria-label="Date" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900">
    <select name="laboratory_id" aria-label="Laboratoire" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900"><option value="">Tous les laboratoires</option></select>
    <select name="filiere_id" aria-label="Filière" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900"><option value="">Toutes les filières</option></select>
    <select name="classe_id" aria-label="Classe" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900"><option value="">Toutes les classes</option></select>
    <select name="teacher_id" aria-label="Professeur" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900"><option value="">Tous les professeurs</option></select>
    <button class="rounded-lg bg-[#12805c] px-5 py-2 font-bold text-white">Filtrer</button>
</form>
<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white p-5">
    <table class="w-full text-left">
        <thead class="bg-[#f4f7f5] text-xs text-slate-500"><tr><th class="px-3 py-2">Code</th><th class="px-3 py-2">Intitulé</th><th class="px-3 py-2">Professeur</th><th class="px-3 py-2">Laboratoire</th><th class="px-3 py-2">Classe</th><th class="px-3 py-2">Date et heure</th><th class="px-3 py-2">État</th><th class="px-3 py-2">Actions</th></tr></thead>
        <tbody>
            <tr class="border-b border-slate-100"><td class="px-3 py-3">TP-2026-0001</td><td class="px-3 py-3">Circuits logiques</td><td class="px-3 py-3">M. Hounkpatin</td><td class="px-3 py-3">Labo Élec 1</td><td class="px-3 py-3">GEI-IT 3</td><td class="px-3 py-3">28/12/2026, 08:00 à 10:00</td><td class="px-3 py-3">Programmée</td><td class="px-3 py-3"><button type="button" class="mr-2 text-[#12805c]">Valider</button> <a href="{{ url('/tp-sessions/edit') }}" class="mr-2 text-[#12805c]">Modifier</a> <button type="button" class="mr-2 text-[#12805c]">Annuler</button></td></tr>
            <tr class="border-b border-slate-100"><td class="px-3 py-3">TP-2026-0002</td><td class="px-3 py-3">Mesures électriques</td><td class="px-3 py-3">M. Dossou</td><td class="px-3 py-3">Labo Élec 2</td><td class="px-3 py-3">GEI-EE 3</td><td class="px-3 py-3">29/12/2026, 14:00 à 16:00</td><td class="px-3 py-3">Validée</td><td class="px-3 py-3"><a href="{{ url('/tp-sessions/report') }}" class="text-[#12805c]">Rapport</a> <button type="button" class="mr-2 text-[#12805c]">Dupliquer</button></td></tr>
        </tbody>
    </table>
</div>
@endsection
