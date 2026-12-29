@extends('layouts.app')

@section('title', 'États de besoins')

@section('content')
@php
    $button = 'rounded-lg border border-[#12805c] bg-white px-5 py-2 font-bold text-[#12805c]';
    $tables = [
        'Stocks faibles et ruptures' => [['Consommable', 'Laboratoire', 'Stock', 'Seuil'], $lowStock->map(fn ($c) => [$c->name, $c->laboratory->name, $c->quantity.' '.$c->unit?->name, $c->alert_threshold])],
        'Proches de la péremption' => [['Consommable', 'Laboratoire', 'Stock', 'Péremption'], $expiring->map(fn ($c) => [$c->name, $c->laboratory->name, $c->quantity.' '.$c->unit?->name, $c->expires_at->format('d/m/Y')])],
        'Matériels hors service' => [['Code', 'Matériel', 'Laboratoire', 'État'], $equipment->map(fn ($e) => [$e->inventory_code, $e->name, $e->laboratory->name, \App\Http\Controllers\Reports\SearchController::EQUIPMENT_STATUSES[$e->status] ?? $e->status])],
    ];
@endphp
<h1 class="mb-4 text-2xl font-bold text-[#0e3b2e]">État des besoins</h1>
<form method="GET" action="{{ route('reports.needs') }}" class="mb-4 flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-5">
    <select name="laboratory_id" aria-label="Laboratoire" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900">
        <option value="">Tous mes laboratoires</option>
        @foreach($laboratories as $lab)
            <option value="{{ $lab->id }}" @selected($selected == $lab->id)>{{ $lab->name }}</option>
        @endforeach
    </select>
    <button class="{{ $button }}">Afficher</button>
    <button name="format" value="xlsx" class="{{ $button }}">Exporter Excel</button>
    <button type="button" onclick="window.print()" class="{{ $button }}">Imprimer / PDF</button>
</form>
@foreach($tables as $title => [$headings, $rows])
    <h2 class="mb-2 mt-5 text-base font-bold text-[#0e3b2e]">{{ $title }}</h2>
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white p-5">
        <table class="w-full text-left">
            <thead class="bg-[#f4f7f5] text-xs text-slate-500">
                <tr>@foreach($headings as $heading)<th class="px-3 py-2">{{ $heading }}</th>@endforeach</tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr class="border-b border-slate-100">@foreach($row as $cell)<td class="px-3 py-3">{{ $cell }}</td>@endforeach</tr>
                @empty
                    <tr><td colspan="4" class="px-3 py-3">Aucun élément.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endforeach
@endsection
