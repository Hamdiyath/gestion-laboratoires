@extends('layouts.app')

@section('title', 'Utilisateurs')

@section('content')
@include('admin.partials.tabs')
@php($field = 'rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm')

<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl font-bold text-[#0e3b2e]">Utilisateurs</h1>
    <a href="{{ route('admin.users.create') }}" class="rounded-lg bg-[#12805c] px-5 py-2 font-bold text-white">Ajouter un utilisateur</a>
</div>

@if(session('status'))
    <p role="status" class="mb-4 rounded-lg bg-emerald-100 px-4 py-3 text-emerald-800">{{ session('status') }}</p>
@endif
@if(session('warning'))
    <p role="alert" class="mb-4 rounded-lg bg-amber-100 px-4 py-3 text-amber-800">{{ session('warning') }}</p>
@endif
@if($errors->any())
    <p role="alert" class="mb-4 rounded-lg bg-red-100 px-4 py-3 text-red-700">{{ $errors->first() }}</p>
@endif

<form method="GET" action="{{ route('admin.users.index') }}" class="mb-4 flex flex-wrap gap-3 rounded-xl border border-slate-200 bg-white p-4">
    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" aria-label="Rechercher" placeholder="Nom ou e-mail" class="{{ $field }}">
    @foreach([['role', 'Tous les rôles', $roles], ['department_id', 'Tous les départements', $departments], ['laboratory_id', 'Tous les laboratoires', $laboratories], ['is_active', 'Tous les états', [1 => 'Actif', 0 => 'Inactif']]] as [$name, $all, $options])
        <select name="{{ $name }}" aria-label="{{ $all }}" class="{{ $field }}">
            <option value="">{{ $all }}</option>
            @foreach($options as $id => $label)
                <option value="{{ $id }}" @selected((string) ($filters[$name] ?? '') === (string) $id)>{{ $label }}</option>
            @endforeach
        </select>
    @endforeach
    <select name="per_page" aria-label="Lignes par page" class="{{ $field }}">
        @foreach([25, 50, 100] as $size)
            <option value="{{ $size }}" @selected(($filters['per_page'] ?? 25) == $size)>{{ $size }} par page</option>
        @endforeach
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
            @forelse($users as $user)
                <tr class="border-b border-slate-100">
                    <td class="px-3 py-3 font-medium">{{ $user->name }} {{ $user->first_name }}</td>
                    <td class="px-3 py-3">{{ $user->email }}</td>
                    <td class="px-3 py-3">{{ $user->roles->map(fn ($role) => $roles[$role->name] ?? $role->name)->join(', ') }}</td>
                    <td class="px-3 py-3">{{ $user->department?->name }}</td>
                    <td class="px-3 py-3">
                        <span class="rounded-full px-3 py-1 text-xs {{ $user->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700' }}">{{ $user->is_active ? 'Actif' : 'Inactif' }}</span>
                    </td>
                    <td class="px-3 py-3">
                        <div class="flex gap-3 whitespace-nowrap">
                            <a href="{{ route('admin.users.edit', $user) }}" class="text-[#12805c]">Modifier</a>
                            @if($user->is_active && $user->last_login_at === null)
                                <form method="POST" action="{{ route('admin.users.invitation', $user) }}">
                                    @csrf
                                    <button class="text-slate-600">Renvoyer l’invitation</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.users.status', $user) }}" @if($user->is_active) onsubmit="return confirm('Désactiver ce compte ?')" @endif>
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="is_active" value="{{ $user->is_active ? 0 : 1 }}">
                                <button class="{{ $user->is_active ? 'text-red-600' : 'text-[#12805c]' }}">{{ $user->is_active ? 'Désactiver' : 'Réactiver' }}</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-3 py-3">Aucun compte pour ces critères.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $users->links() }}</div>
</div>
@endsection
