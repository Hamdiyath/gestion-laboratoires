@extends('layouts.app')

@section('title', 'Journal des actions')

@section('content')
{{-- Données d'exemple, à remplacer par celles du contrôleur --}}
@include('admin.partials.tabs')
<h1 class="mb-4 text-2xl font-bold text-[#0e3b2e]">Journal des actions</h1>
<form class="mb-4 flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-5">
    <label class="text-xs text-slate-500">Du <input type="date" name="from" class="mt-1 block rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900"></label>
    <label class="text-xs text-slate-500">Au <input type="date" name="to" class="mt-1 block rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900"></label>
    <select name="user_id" aria-label="Utilisateur" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900"><option value="">Utilisateur</option></select>
    <select name="action" aria-label="Action" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900"><option value="">Action</option><option value=login.success>Connexion r&eacute;ussie</option><option value=login.failed>Connexion &eacute;chou&eacute;e</option><option value=login.blocked>Connexion bloqu&eacute;e</option><option value=login.suspicious>Connexion suspecte</option><option value=logout>D&eacute;connexion</option><option value=password.reset_requested>Lien de r&eacute;initialisation demand&eacute;</option><option value=password.reset>Mot de passe r&eacute;initialis&eacute;</option><option value=account.invited>Compte invit&eacute;</option><option value=access.denied>Acc&egrave;s refus&eacute;</option></select>
    <select name="module" aria-label="Module" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900"><option value="">Module</option></select>
    <button class="rounded-lg border border-[#12805c] bg-white px-5 py-2 font-bold text-[#12805c] focus:bg-[#12805c] focus:text-white active:bg-[#12805c] active:text-white">Filtrer</button>
    <button type="button" class="rounded-lg border border-[#12805c] bg-white px-5 py-2 font-bold text-[#12805c] focus:bg-[#12805c] focus:text-white active:bg-[#12805c] active:text-white">Exporter Excel</button>
</form>
<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white p-5">
    <table class="w-full text-left">
        <thead class="bg-[#f4f7f5] text-xs text-slate-500"><tr><th class="px-3 py-2">Date</th><th class="px-3 py-2">Utilisateur</th><th class="px-3 py-2">Action</th><th class="px-3 py-2">Module</th><th class="px-3 py-2">Objet</th><th class="px-3 py-2">Adresse réseau</th></tr></thead>
        <tbody>
            <tr class="border-b border-slate-100"><td class="px-3 py-3">25/12/2026 09:12</td><td class="px-3 py-3">Dossou Afi</td><td class="px-3 py-3">Création</td><td class="px-3 py-3">Comptes</td><td class="px-3 py-3">Utilisateur Agossou Sena</td><td class="px-3 py-3">192.168.1.10</td></tr>
        </tbody>
    </table>
</div>
@endsection
