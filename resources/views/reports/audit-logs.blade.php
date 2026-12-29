@extends('layouts.app')

@section('title', 'Journal des actions')

@section('content')
@php
    $field = 'rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900';
    $button = 'rounded-lg border border-[#12805c] bg-white px-5 py-2 font-bold text-[#12805c]';
@endphp
@include('admin.partials.tabs')
<h1 class="mb-4 text-2xl font-bold text-[#0e3b2e]">Journal des actions</h1>
<form method="GET" action="{{ route('admin.audit-logs') }}" class="mb-4 flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-5">
    <label class="text-xs text-slate-500">Du <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="mt-1 block {{ $field }}"></label>
    <label class="text-xs text-slate-500">Au <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="mt-1 block {{ $field }}"></label>
    <select name="user_id" aria-label="Utilisateur" class="{{ $field }}">
        <option value="">Utilisateur</option>
        @foreach($users as $user)
            <option value="{{ $user->id }}" @selected(($filters['user_id'] ?? '') == $user->id)>{{ $user->name }} {{ $user->first_name }}</option>
        @endforeach
    </select>
    @foreach([['action', 'Action', $actions], ['module', 'Module', $modules]] as [$name, $label, $options])
        <select name="{{ $name }}" aria-label="{{ $label }}" class="{{ $field }}">
            <option value="">{{ $label }}</option>
            @foreach($options as $option)
                <option value="{{ $option }}" @selected(($filters[$name] ?? '') === $option)>{{ $option }}</option>
            @endforeach
        </select>
    @endforeach
    <button class="{{ $button }}">Filtrer</button>
    <button name="format" value="xlsx" class="{{ $button }}">Exporter Excel</button>
</form>
<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white p-5">
    <table class="w-full text-left">
        <thead class="bg-[#f4f7f5] text-xs text-slate-500"><tr><th class="px-3 py-2">Date</th><th class="px-3 py-2">Utilisateur</th><th class="px-3 py-2">Action</th><th class="px-3 py-2">Module</th><th class="px-3 py-2">Adresse réseau</th></tr></thead>
        <tbody>
            @forelse($logs as $log)
                <tr class="border-b border-slate-100">
                    <td class="px-3 py-3">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                    <td class="px-3 py-3">{{ $log->user?->name }} {{ $log->user?->first_name }}</td>
                    <td class="px-3 py-3">{{ $log->action }}</td>
                    <td class="px-3 py-3">{{ $log->module }}</td>
                    <td class="px-3 py-3">{{ $log->ip_address }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-3 py-3">Aucune action.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $logs->links() }}</div>
</div>
@endsection
