@extends('layouts.app')

@section('title', 'Historique des TP')

@section('content')
@php($field = 'mt-1 block rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900')
<h1 class="mb-4 text-2xl font-bold text-[#0e3b2e]">Historique des travaux pratiques</h1>
@if(session('status'))
    <p role="status" class="mb-4 rounded-lg bg-emerald-100 px-4 py-3 text-emerald-800">{{ session('status') }}</p>
@endif
<form class="mb-4 flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-5">
    <label class="text-xs text-slate-500">Du <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="{{ $field }}"></label>
    <label class="text-xs text-slate-500">Au <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="{{ $field }}"></label>
    <button class="rounded-lg bg-[#12805c] px-5 py-2 font-bold text-white">Rechercher</button>
    <a href="{{ route('tp-sessions.history.export', $filters) }}" class="rounded-lg border border-[#12805c] px-5 py-2 font-bold text-[#12805c]">Exporter en Excel</a>
    @error('to')<span class="text-red-600">{{ $message }}</span>@enderror
</form>
<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white p-5">
    <p class="mb-3 text-xs text-slate-500">{{ $sessions->total() }} séance(s)</p>
    <table class="w-full text-left">
        <thead class="bg-[#f4f7f5] text-xs text-slate-500">
            <tr>
                @foreach(['Code', 'Intitulé', 'Professeur', 'Laboratoire', 'Filière', 'Date', 'État', 'Rapport ou motif', 'Ressources', 'Action'] as $heading)
                    <th class="px-3 py-2">{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($sessions as $session)
                <tr class="border-b border-slate-100">
                    @foreach([$session->code, $session->title, $session->teacher->name.' '.$session->teacher->first_name, $session->laboratory->name, $session->filiere->name, $session->date->format('d/m/Y'), $session->status->label(), $session->report?->content ?? $session->cancelled_reason, $session->equipment->pluck('name')->concat($session->consumables->map(fn ($item) => $item->name.' : '.(float) $item->pivot->quantity))->implode(', ')] as $cell)
                        <td class="px-3 py-3">{{ $cell }}</td>
                    @endforeach
                    <td class="px-3 py-3">
                        @if($session->teacher_id === auth()->id())
                            <a href="{{ route('tp-sessions.duplicate', $session) }}" class="text-[#12805c]">Dupliquer</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="10" class="px-3 py-3">Aucune séance pour cette période.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $sessions->links() }}</div>
</div>
@endsection
