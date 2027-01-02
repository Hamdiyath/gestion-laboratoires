@extends('layouts.app')

@section('title', 'Travaux pratiques')

@section('content')
@php($field = 'rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl font-bold text-[#0e1f3b]">Planning des travaux pratiques</h1>
    <div class="flex gap-3">
        <a href="{{ route('tp-sessions.history') }}" class="rounded-lg border border-[#123c80] px-5 py-2 font-bold text-[#123c80]">Historique</a>
        @if(auth()->user()->hasRole(\App\Enums\RoleName::Teacher))
            <a href="{{ route('tp-sessions.create') }}" class="rounded-lg bg-[#123c80] px-5 py-2 font-bold text-white">Programmer un TP</a>
        @endif
    </div>
</div>

@if(session('status'))
    <p role="status" class="mb-4 rounded-lg bg-blue-100 px-4 py-3 text-blue-800">{{ session('status') }}</p>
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
    <button class="rounded-lg bg-[#123c80] px-5 py-2 font-bold text-white">Filtrer</button>
</form>

<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white p-5">
    <table class="w-full text-left">
        <thead class="bg-[#f4f5f7] text-xs text-slate-500">
            <tr>
                @foreach(['Code', 'Intitulé', 'Professeur', 'Laboratoire', 'Classe', 'Date et heure', 'État', 'Actions'] as $heading)
                    <th class="px-3 py-2">{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($sessions as $session)
                <tr class="border-b border-slate-100">
                    <td class="px-3 py-3">{{ $session->code }}</td>
                    <td class="px-3 py-3">{{ $session->title }}
                        @php($prevus = $session->plannedEquipment->pluck('name')->concat($session->plannedConsumables->map(fn ($item) => $item->name.' : '.(float) $item->pivot->quantity.' '.$item->unit?->name)))
                        @if($prevus->isNotEmpty())<span class="block text-xs text-slate-500">Prévu : {{ $prevus->implode(', ') }}</span>@endif
                    </td>
                    <td class="px-3 py-3">{{ $session->teacher->name }} {{ $session->teacher->first_name }}</td>
                    <td class="px-3 py-3">{{ $session->laboratory->name }}</td>
                    <td class="px-3 py-3">{{ $session->classe->name }}</td>
                    <td class="px-3 py-3">{{ $session->date->format('d/m/Y') }}, {{ substr($session->start_time, 0, 5) }} à {{ substr($session->end_time, 0, 5) }}</td>
                    <td class="px-3 py-3">{{ $session->status->label() }}</td>
                    <td class="px-3 py-3">
                        @php($manages = in_array($session->laboratory_id, app(\App\Services\Auth\AccessScope::class)->laboratoryIds(auth()->user())))
                        @if($manages && $session->status === \App\Enums\TpStatus::Planned)
                            <form method="POST" action="{{ route('tp-sessions.approval', $session) }}" class="mb-2">
                                @csrf
                                <button class="font-bold text-[#123c80]">Valider</button>
                            </form>
                        @endif
                        @if($session->teacher_id === auth()->id() && $session->status === \App\Enums\TpStatus::Approved && $session->date->toDateString() <= now('Africa/Porto-Novo')->toDateString())
                            <a href="{{ route('tp-sessions.report', $session) }}" class="mb-2 block font-bold text-[#123c80]">Rapport</a>
                        @endif
                        @if($session->teacher_id === auth()->id())
                            <a href="{{ route('tp-sessions.edit', $session) }}" class="mr-2 text-[#123c80]">Modifier</a>
                            <a href="{{ route('tp-sessions.duplicate', $session) }}" class="text-[#123c80]">Dupliquer</a>
                        @endif
                        @if(($manages || $session->teacher_id === auth()->id()) && in_array($session->status, [\App\Enums\TpStatus::Planned, \App\Enums\TpStatus::Approved]))
                            <form method="POST" action="{{ route('tp-sessions.cancel', $session) }}" class="flex gap-2" onsubmit="return confirm('Annuler cette séance ?')">
                                @csrf
                                <input name="cancelled_reason" required maxlength="500" placeholder="Motif" aria-label="Motif d’annulation" class="w-36 rounded-lg border border-slate-200 px-2 py-1">
                                <button class="text-red-600">Annuler</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-3 py-3">Aucune séance pour ces critères.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $sessions->links() }}</div>
</div>
@endsection
