@extends('layouts.app')

@section('title', 'Consultation')

@section('content')
@php
    $field = 'rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900';
    $button = 'rounded-lg border border-[#12805c] bg-white px-5 py-2 font-bold text-[#12805c]';
@endphp
<h1 class="mb-4 text-2xl font-bold text-[#0e3b2e]">Consultation par période</h1>
<form method="GET" action="{{ route('search') }}" class="mb-4 flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-5">
    <label class="text-xs text-slate-500">Du <input type="date" name="from" value="{{ $filters['from'] }}" class="mt-1 block {{ $field }}"></label>
    <label class="text-xs text-slate-500">Au <input type="date" name="to" value="{{ $filters['to'] }}" class="mt-1 block {{ $field }}"></label>
    <select name="module" aria-label="Module" class="{{ $field }}">
        @foreach(\App\Http\Controllers\Reports\SearchController::MODULES as $value => $label)
            <option value="{{ $value }}" @selected($module === $value)>{{ $label }}</option>
        @endforeach
    </select>
    @foreach([['laboratory_id', 'Laboratoire', $laboratories], ['filiere_id', 'Filière', $filieres], ['classe_id', 'Classe', $classes]] as [$name, $label, $options])
        <select name="{{ $name }}" aria-label="{{ $label }}" class="{{ $field }}">
            <option value="">{{ $label }}</option>
            @foreach($options as $option)
                <option value="{{ $option->id }}" @selected(($filters[$name] ?? '') == $option->id)>{{ $option->name }}</option>
            @endforeach
        </select>
    @endforeach
    <select name="status" aria-label="État" class="{{ $field }}">
        <option value="">État</option>
        @foreach($statuses as $value => $label)
            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <button class="{{ $button }}">Rechercher</button>
    <button name="format" value="xlsx" class="{{ $button }}">Exporter Excel</button>
    <button type="button" onclick="window.print()" class="{{ $button }}">Imprimer / PDF</button>
    @error('to')<span class="text-red-600">{{ $message }}</span>@enderror
</form>
<p class="mb-2 text-slate-500">{{ $rows->count() }} élément(s) trouvé(s)</p>
<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white p-5">
    <table class="w-full text-left">
        <thead class="bg-[#f4f7f5] text-xs text-slate-500"><tr><th class="px-3 py-2">Code</th><th class="px-3 py-2">Désignation</th><th class="px-3 py-2">Laboratoire</th><th class="px-3 py-2">Date</th></tr></thead>
        <tbody>
            @forelse($rows as $row)
                <tr class="border-b border-slate-100">@foreach($row as $cell)<td class="px-3 py-3">{{ $cell }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="4" class="px-3 py-3">Aucun élément.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
