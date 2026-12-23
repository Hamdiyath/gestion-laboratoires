@extends('layouts.app')

@section('title', 'Tableau de bord')

@section('content')
{{-- Données d'exemple, à remplacer par celles de la base, limitées au périmètre du compte --}}
@php
    $figures = [
        ['342', 'Matériels', 'border-[#12805c]'],
        ['58', 'Consommables', 'border-[#2f9e44]'],
        ['7', 'TP cette semaine', 'border-[#f2a900]'],
        ['3', 'Incidents non résolus', 'border-red-600'],
    ];
    $panels = [
        'Consommables en alerte' => [
            ['Fil électrique', 'Stock faible : 2 rouleaux'],
            ['Étain de soudure', 'Stock faible : 1,5 kg'],
            ['Alcool isopropylique', 'Péremption dans 20 jours'],
        ],
        'Incidents non résolus' => [
            ['Oscilloscope · Labo Élec 1', 'Depuis 6 jours'],
            ['Switch · Labo Réseau', 'Depuis 2 jours'],
        ],
        'Séances sans rapport' => [
            ['Circuits logiques · M. Hounkpatin', '10/12/2026'],
            ['Réseaux locaux · Dr Kpossou', '11/12/2026'],
        ],
        'Matériels en panne, volés ou réformés' => [
            ['Oscilloscope · Labo Élec 1', 'En panne'],
            ['Multimètre · Atelier', 'Réformé'],
        ],
    ];
@endphp

<div class="mb-5 flex flex-wrap items-end justify-between gap-3">
    <h1 class="text-2xl font-bold text-[#0e3b2e]">Tableau de bord</h1>
    <label class="text-xs text-slate-500">Laboratoire
        <select class="mt-1 block rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900">
            <option>Tous mes laboratoires</option>
        </select>
    </label>
</div>

<div class="mb-5 grid grid-cols-2 gap-4 lg:grid-cols-4">
    @foreach($figures as [$value, $label, $color])
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="border-l-4 pl-3 {{ $color }}">
                <p class="text-3xl font-bold text-[#0e3b2e]">{{ $value }}</p>
                <p class="text-slate-500">{{ $label }}</p>
            </div>
        </div>
    @endforeach
</div>

<div class="grid gap-4 lg:grid-cols-2">
    @foreach($panels as $title => $rows)
        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="mb-2 text-base font-bold text-[#0e3b2e]">{{ $title }}</h2>
            @foreach($rows as [$name, $detail])
                <a href="#" class="flex justify-between gap-3 border-b border-slate-100 py-3 hover:bg-emerald-50">
                    <span>{{ $name }}</span>
                    <span class="text-right text-slate-500">{{ $detail }}</span>
                </a>
            @endforeach
        </section>
    @endforeach
</div>
@endsection
