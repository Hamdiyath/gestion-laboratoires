@extends('layouts.app')

@section('title', 'Utilisateurs')

@section('content')
@include('admin.partials.tabs')
{{-- Données d'exemple : à remplacer par les comptes envoyés par le contrôleur --}}
@php
    use App\Enums\RoleName;

    $users = [
        ['Afi', 'Dossou', 'a.dossou@example.com', [RoleName::DepartmentHead, RoleName::Teacher], 'Génie Électrique', true],
        ['Koffi', 'Hounkpatin', 'k.hounkpatin@example.com', [RoleName::LaboratoryHead], 'Génie Électrique', true],
        ['Sena', 'Agossou', 's.agossou@example.com', [RoleName::ClassHead], 'Génie Électrique', false],
    ];
    $field = 'rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm';
@endphp

<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl font-bold text-[#0e3b2e]">Utilisateurs</h1>
    <a href="{{ url('/admin/users/create') }}" class="rounded-lg bg-[#12805c] px-5 py-2 font-bold text-white">Ajouter un utilisateur</a>
</div>

<form class="mb-4 flex flex-wrap gap-3 rounded-xl border border-slate-200 bg-white p-4">
    <input type="search" name="q" aria-label="Rechercher" placeholder="Nom ou e-mail" class="{{ $field }}">
    <select name="role" aria-label="Rôle" class="{{ $field }}">
        <option value="">Tous les rôles</option>
        @foreach(RoleName::cases() as $role)
            <option value="{{ $role->value }}">{{ $role->label() }}</option>
        @endforeach
    </select>
    <select name="department_id" aria-label="Département" class="{{ $field }}">
        <option value="">Tous les départements</option>
    </select>
    <select name="laboratory_id" aria-label="Laboratoire" class="{{ $field }}">
        <option value="">Tous les laboratoires</option>
    </select>
    <select name="is_active" aria-label="État" class="{{ $field }}">
        <option value="">Tous les états</option>
        <option value="1">Actif</option>
        <option value="0">Inactif</option>
    </select>
    <button class="rounded-lg border border-[#12805c] px-5 py-2 font-bold text-[#12805c]">Filtrer</button>
</form>

<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white p-4">
    <table class="w-full text-left">
        <thead class="bg-[#f4f7f5] text-xs text-slate-500">
            <tr>
                @foreach(['Nom et prénom', 'E-mail', 'Rôles', 'Département', 'État', 'Actions'] as $heading)
                    <th class="px-3 py-2">{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($users as [$firstName, $name, $email, $roleList, $department, $active])
                <tr class="border-b border-slate-100">
                    <td class="px-3 py-3 font-medium">{{ $name }} {{ $firstName }}</td>
                    <td class="px-3 py-3">{{ $email }}</td>
                    <td class="px-3 py-3">{{ collect($roleList)->map->label()->join(', ') }}</td>
                    <td class="px-3 py-3">{{ $department }}</td>
                    <td class="px-3 py-3">
                        <span class="rounded-full px-3 py-1 text-xs {{ $active ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700' }}">{{ $active ? 'Actif' : 'Inactif' }}</span>
                    </td>
                    <td class="whitespace-nowrap px-3 py-3">
                        <a href="{{ url('/admin/users/edit') }}" class="text-[#12805c]">Modifier</a> @if($active) <button type=button class='ml-3 text-slate-600'>Renvoyer l&rsquo;invitation</button> @endif
                        <button type="button" class="ml-3 text-slate-600">{{ $active ? 'Désactiver' : 'Réactiver' }}</button>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
