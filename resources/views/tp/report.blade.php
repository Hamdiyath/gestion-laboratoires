@extends('layouts.app')

@section('title', 'Rapport de séance')

@section('content')
@php($field = 'rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900')
<h1 class="text-2xl font-bold text-[#0e1f3b]">Rapport de séance</h1>
<p class="mb-4 text-slate-500">{{ $session->code }}, {{ $session->title }}, {{ $session->date->format('d/m/Y') }}</p>
<form method="POST" action="{{ route('tp-sessions.report.store', $session) }}" class="max-w-4xl rounded-xl border border-slate-200 bg-white p-5">
    @csrf
    @if($errors->any())
        <p role="alert" class="mb-4 rounded-lg bg-red-100 px-4 py-3 text-red-700">{{ $errors->first() }}</p>
    @endif
    <label class="block text-xs text-slate-500">Observations *
        <textarea name="content" rows="6" required maxlength="5000" class="mt-1 block w-full {{ $field }}">{{ old('content') }}</textarea>
    </label>

    <fieldset class="mt-4">
        <legend class="text-xs text-slate-500">Matériels utilisés</legend>
        @forelse($equipment as $item)
            <label class="mt-2 flex gap-2 text-sm">
                <input type="checkbox" name="equipment_ids[]" value="{{ $item->id }}" @checked(in_array($item->id, (array) old('equipment_ids', $errors->any() ? [] : $session->plannedEquipment->modelKeys())))>
                {{ $item->name }} ({{ $item->inventory_code }})
            </label>
        @empty
            <p class="mt-2 text-sm text-slate-500">Aucun matériel dans ce laboratoire.</p>
        @endforelse
    </fieldset>

    <fieldset class="mt-4">
        <legend class="text-xs text-slate-500">Consommables utilisés (quantité)</legend>
        @forelse($consumables as $item)
            <label class="mt-2 flex flex-wrap items-center gap-3 text-sm">
                <span class="w-64">{{ $item->name }} (stock : {{ $item->quantity }} {{ $item->unit?->name }})@if($prevu = $session->plannedConsumables->firstWhere('id', $item->id)) · prévu : {{ (float) $prevu->pivot->quantity }}@endif</span>
                <input type="number" name="consumed[{{ $item->id }}]" value="{{ old('consumed.'.$item->id) }}" min="0" max="{{ $item->quantity }}" step="0.001" class="w-32 {{ $field }}">
            </label>
        @empty
            <p class="mt-2 text-sm text-slate-500">Aucun consommable dans ce laboratoire.</p>
        @endforelse
    </fieldset>

    <p class="mt-4 text-sm"><a href="{{ route('incidents.create') }}" target="_blank" class="font-bold text-[#123c80] underline">Signaler un incident ou une panne</a></p>

    <div class="mt-5 flex gap-3">
        <button type="submit" class="rounded-lg bg-[#123c80] px-5 py-2 font-bold text-white">Enregistrer le rapport</button>
        <a href="{{ route('tp-sessions.index') }}" class="rounded-lg border border-slate-300 px-5 py-2 text-slate-600">Annuler</a>
    </div>
</form>
@endsection
