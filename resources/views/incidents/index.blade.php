@extends('layouts.app')

@section('title', 'Incidents')

@section('content')
@php($field = 'rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div><h1 class="text-2xl font-bold text-[#0e3b2e]">Incidents</h1><p class="mt-1 text-slate-500">Déclarations, suivi et résolution des incidents matériels.</p></div>
    @can('create', \App\Models\Incident::class)
        <a href="{{ route('incidents.create') }}" class="rounded-lg bg-[#12805c] px-4 py-2 font-bold text-white">Déclarer un incident</a>
    @endcan
</div>
@if(session('status'))<div class="mb-4 rounded-lg bg-emerald-50 p-3 text-emerald-800" role="status">{{ session('status') }}</div>@endif
<form method="GET" class="mb-4 flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4">
    <label class="grid gap-1 text-xs text-slate-600">Recherche<input type="search" name="search" value="{{ $filters['search'] ?? '' }}" class="{{ $field }}" placeholder="Code, matériel ou déclarant"></label>
    <label class="grid gap-1 text-xs text-slate-600">État<select name="status" class="{{ $field }}"><option value="">Tous</option>@foreach($statuses as $status)<option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>@endforeach</select></label>
    <label class="grid gap-1 text-xs text-slate-600">Type<select name="type" class="{{ $field }}"><option value="">Tous</option>@foreach($types as $type)<option value="{{ $type->value }}" @selected(($filters['type'] ?? '') === $type->value)>{{ $type->label() }}</option>@endforeach</select></label>
    <label class="grid gap-1 text-xs text-slate-600">Gravité<select name="severity" class="{{ $field }}"><option value="">Toutes</option>@foreach($severities as $severity)<option value="{{ $severity->value }}" @selected(($filters['severity'] ?? '') === $severity->value)>{{ $severity->label() }}</option>@endforeach</select></label>
    <label class="grid gap-1 text-xs text-slate-600">Laboratoire<select name="laboratory_id" class="{{ $field }}"><option value="">Tous</option>@foreach($laboratories as $laboratory)<option value="{{ $laboratory->id }}" @selected(($filters['laboratory_id'] ?? '') == $laboratory->id)>{{ $laboratory->name }}</option>@endforeach</select></label>
    <label class="grid gap-1 text-xs text-slate-600">Du<input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="{{ $field }}"></label>
    <label class="grid gap-1 text-xs text-slate-600">Au<input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="{{ $field }}"></label>
    <button class="rounded-lg border border-[#12805c] px-5 py-2 font-semibold text-[#12805c]">Filtrer</button>
    @if($filters !== [])<a href="{{ route('incidents.index') }}" class="px-2 py-2 text-slate-600">Effacer</a>@endif
</form>
<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white p-4">
    <table class="w-full text-left"><thead class="bg-[#f4f7f5] text-xs text-slate-500"><tr><th class="px-3 py-2">Code / date</th><th class="px-3 py-2">Matériel</th><th class="px-3 py-2">Laboratoire</th><th class="px-3 py-2">Déclarant</th><th class="px-3 py-2">Type / gravité</th><th class="px-3 py-2">État</th></tr></thead><tbody>
        @forelse($incidents as $incident)
            <tr class="border-b border-slate-100"><td class="px-3 py-3"><a href="{{ route('incidents.show', $incident) }}" class="font-mono font-semibold text-[#12805c]">{{ $incident->code }}</a><div class="text-xs text-slate-500">{{ $incident->occurred_on->format('d/m/Y') }}</div></td><td class="px-3 py-3">{{ $incident->equipment->name }}<div class="font-mono text-xs text-slate-500">{{ $incident->equipment->inventory_code }}</div></td><td class="px-3 py-3">{{ $incident->laboratory->name }}</td><td class="px-3 py-3">{{ trim($incident->reporter->first_name.' '.$incident->reporter->name) }}</td><td class="px-3 py-3">{{ $incident->type->label() }}<div class="text-xs text-slate-500">Gravité : {{ $incident->severity->label() }}</div></td><td class="px-3 py-3"><x-incident-status :status="$incident->status" /></td></tr>
        @empty<tr><td colspan="6" class="px-3 py-8 text-center text-slate-500">Aucun incident pour ces critères.</td></tr>@endforelse
    </tbody></table>
</div>
<div class="mt-4">{{ $incidents->links() }}</div>
@endsection
