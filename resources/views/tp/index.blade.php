@extends('layouts.app')

@section('title', 'Travaux pratiques')

@section('content')
@php($field = 'rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl font-bold text-[#0e3b2e]">Planning des travaux pratiques</h1>
    <div class="flex gap-3">
        <a href="{{ route('tp-sessions.history') }}" class="rounded-lg border border-[#12805c] px-5 py-2 font-bold text-[#12805c]">Historique</a>
        @if(auth()->user()->hasRole(\App\Enums\RoleName::Teacher))
            <a href="{{ route('tp-sessions.create') }}" class="rounded-lg bg-[#12805c] px-5 py-2 font-bold text-white">Programmer un TP</a>
        @endif
    </div>
</div>

@if(session('status'))
    <p role="status" class="mb-4 rounded-lg bg-emerald-100 px-4 py-3 text-emerald-800">{{ session('status') }}</p>
@endif

<form class="mb-4 flex flex-wrap gap-3 rounded-xl border border-slate-200 bg-white p-5">
    <select name="period" aria-label="Vue" class="{{ $field }}">
        @foreach(['day' => 'Jour', 'week' => 'Semaine', 'month' => 'Mois'] as $value => $label)
            <option value="{{ $value }}" @selected(($filters['period'] ?? 'week') === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <input type="date" name="date" value="{{ $filters['date'] ?? '' }}" aria-label="Date" class="{{ $field }}">
    @foreach([['laboratory_id', 'Tous les laboratoires', $laboratories], ['filiere_id', 'Toutes les filières', $filieres], ['classe_id', 'Toutes les classes', $classes], ['teacher_id', 'Tous les professeurs', $teachers]] as [$name, $all, $options])
        <select name="{{ $name }}" aria-label="{{ $all }}" class="{{ $field }}">
            <option value="">{{ $all }}</option>
            @foreach($options as $option)
                <option value="{{ $option->id }}" @selected(($filters[$name] ?? '') == $option->id)>{{ $option->name }}</option>
            @endforeach
        </select>
    @endforeach
    <button class="rounded-lg bg-[#12805c] px-5 py-2 font-bold text-white">Filtrer</button>
</form>

<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white p-5">
    <table class="w-full text-left">
        <thead class="bg-[#f4f7f5] text-xs text-slate-500">
            <tr>
                @foreach(['Code', 'Intitulé', 'Professeur', 'Laboratoire', 'Classe', 'Date et heure', 'État'] as $heading)
                    <th class="px-3 py-2">{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($sessions as $session)
                <tr class="border-b border-slate-100">
                    <td class="px-3 py-3">{{ $session->code }}</td>
                    <td class="px-3 py-3">{{ $session->title }}</td>
                    <td class="px-3 py-3">{{ $session->teacher->name }} {{ $session->teacher->first_name }}</td>
                    <td class="px-3 py-3">{{ $session->laboratory->name }}</td>
                    <td class="px-3 py-3">{{ $session->classe->name }}</td>
                    <td class="px-3 py-3">{{ $session->date->format('d/m/Y') }}, {{ substr($session->start_time, 0, 5) }} à {{ substr($session->end_time, 0, 5) }}</td>
                    <td class="px-3 py-3">{{ $session->status->label() }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-3 py-3">Aucune séance pour ces critères.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $sessions->links() }}</div>
</div>
@endsection
