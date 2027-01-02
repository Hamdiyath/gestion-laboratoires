@extends('layouts.app')

@section('title', 'Tableau de bord')

@section('content')
@php
    $panels = [
        'Consommables en alerte' => $lowStock->map(fn ($c) => [$c->name, 'Stock faible : '.$c->quantity.' '.$c->unit?->name])
            ->concat($expiring->map(fn ($c) => [$c->name, 'Péremption le '.$c->expires_at->format('d/m/Y')])),
        'Séances sans rapport' => $missingReports->map(fn ($s) => [$s->title.' · '.$s->teacher->name, $s->date->format('d/m/Y')]),
        'Incidents non résolus' => $incidents->map(fn ($i) => [$i->code.' · '.$i->equipment?->name, $i->occurred_on->format('d/m/Y')]),
        'Matériels hors service' => $outOfService->map(fn ($e) => [$e->name.' · '.$e->laboratory->name, \App\Http\Controllers\Reports\SearchController::EQUIPMENT_STATUSES[$e->status] ?? $e->status]),
    ];
@endphp

<div class="mb-5 flex flex-wrap items-end justify-between gap-3">
    <h1 class="text-2xl font-bold text-[#0e1f3b]">Tableau de bord</h1>
    <form method="GET" action="{{ route('dashboard') }}">
        <label class="text-xs text-slate-500">Laboratoire
            <select name="laboratory_id" onchange="this.form.submit()" class="mt-1 block rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900">
                <option value="">Tous mes laboratoires</option>
                @foreach($laboratories as $lab)
                    <option value="{{ $lab->id }}" @selected($selected == $lab->id)>{{ $lab->name }}</option>
                @endforeach
            </select>
        </label>
    </form>
</div>

<div class="mb-5 grid grid-cols-2 gap-4 lg:grid-cols-5">
    @foreach($figures as [$value, $label, $color])
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="border-l-4 pl-3 {{ $color }}">
                <p class="text-3xl font-bold text-[#0e1f3b]">{{ $value }}</p>
                <p class="text-slate-500">{{ $label }}</p>
            </div>
        </div>
    @endforeach
</div>

<div class="grid gap-4 lg:grid-cols-2">
    @foreach($panels as $title => $rows)
        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="mb-2 text-base font-bold text-[#0e1f3b]">{{ $title }}</h2>
            @forelse($rows as [$name, $detail])
                <div class="flex justify-between gap-3 border-b border-slate-100 py-3">
                    <span>{{ $name }}</span>
                    <span class="text-right text-slate-500">{{ $detail }}</span>
                </div>
            @empty
                <p class="py-3 text-slate-500">Rien à signaler.</p>
            @endforelse
        </section>
    @endforeach
</div>
@endsection
