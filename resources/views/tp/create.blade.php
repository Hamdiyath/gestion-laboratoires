@extends('layouts.app')

@section('title', ($editing ?? false) ? 'Modifier le TP' : 'Programmer un TP')

@section('content')
@php
    $field = 'mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900';
    $session = $session ?? null;
    $editing = $editing ?? false;
    $values = $session ? [
        ...$session->only(['title', 'objective', 'expected_students', 'laboratory_id', 'classe_id']),
        'date' => $editing ? $session->date->format('Y-m-d') : '',
        'start_time' => substr($session->start_time, 0, 5),
        'end_time' => substr($session->end_time, 0, 5),
    ] : [];
@endphp
<h1 class="mb-4 text-2xl font-bold text-[#0e1f3b]">{{ $editing ? 'Modifier le TP '.$session->code : 'Programmer un TP' }}</h1>

<form method="POST" action="{{ $editing ? route('tp-sessions.update', $session) : route('tp-sessions.store') }}" class="max-w-4xl rounded-xl border border-slate-200 bg-white p-5">
    @csrf
    @if($editing) @method('PUT') @endif
    <div class="grid gap-4 md:grid-cols-2">
        @foreach([['title', 'Intitulé *', 'text'], ['objective', 'Objectif pédagogique *', 'text'], ['expected_students', 'Nombre d’étudiants *', 'number'], ['date', 'Date *', 'date'], ['start_time', 'Début *', 'time'], ['end_time', 'Fin *', 'time']] as [$name, $label, $type])
            <label class="block text-xs text-slate-500">{{ $label }}
                <input type="{{ $type }}" name="{{ $name }}" value="{{ old($name, $values[$name] ?? '') }}" required class="{{ $field }}">
                @error($name)<span class="text-red-600">{{ $message }}</span>@enderror
            </label>
        @endforeach

        @foreach([['laboratory_id', 'Laboratoire *', $laboratories], ['classe_id', 'Classe *', $classes]] as [$name, $label, $options])
            <label class="block text-xs text-slate-500">{{ $label }}
                <select name="{{ $name }}" required class="{{ $field }}">
                    <option value="">Choisir</option>
                    @foreach($options as $option)
                        <option value="{{ $option->id }}" @selected(old($name, $values[$name] ?? '') == $option->id)>{{ $option->name }}</option>
                    @endforeach
                </select>
                @error($name)<span class="text-red-600">{{ $message }}</span>@enderror
            </label>
        @endforeach
    </div>

    @php
        $chosenEquipment = old('planned_equipment', $session?->plannedEquipment->modelKeys() ?? []);
        $chosenQuantities = old('planned_consumables', $session?->plannedConsumables->mapWithKeys(fn ($item) => [$item->id => (float) $item->pivot->quantity])->all() ?? []);
        $labNames = $laboratories->pluck('name', 'id');
    @endphp
    <fieldset class="mt-5">
        <legend class="text-xs text-slate-500">Matériels prévus</legend>
        @forelse($equipment as $item)
            <label class="mt-2 flex gap-2 text-sm" data-lab="{{ $item->laboratory_id }}">
                <input type="checkbox" name="planned_equipment[]" value="{{ $item->id }}" @checked(in_array($item->id, (array) $chosenEquipment))>
                {{ $item->name }} ({{ $item->inventory_code }}) · {{ $labNames[$item->laboratory_id] ?? '' }}
            </label>
        @empty
            <p class="mt-2 text-sm text-slate-500">Aucun matériel disponible.</p>
        @endforelse
        @error('planned_equipment')<p class="mt-1 text-red-600">{{ $message }}</p>@enderror
    </fieldset>
    <fieldset class="mt-5">
        <legend class="text-xs text-slate-500">Consommables prévus (quantité)</legend>
        @forelse($consumables as $item)
            <label class="mt-2 flex flex-wrap items-center gap-3 text-sm" data-lab="{{ $item->laboratory_id }}">
                <span class="w-72">{{ $item->name }} (stock : {{ $item->quantity }} {{ $item->unit?->name }}) · {{ $labNames[$item->laboratory_id] ?? '' }}</span>
                <input type="number" name="planned_consumables[{{ $item->id }}]" value="{{ $chosenQuantities[$item->id] ?? '' }}" min="0" step="0.001" class="w-32 rounded-lg border border-slate-200 px-3 py-2">
            </label>
        @empty
            <p class="mt-2 text-sm text-slate-500">Aucun consommable disponible.</p>
        @endforelse
        @error('planned_consumables')<p class="mt-1 text-red-600">{{ $message }}</p>@enderror
    </fieldset>

    <div class="mt-5 flex gap-3">
        <button type="submit" class="rounded-lg bg-[#123c80] px-5 py-2 font-bold text-white">{{ $editing ? 'Enregistrer' : 'Programmer' }}</button>
        <a href="{{ route('tp-sessions.index') }}" class="rounded-lg border border-slate-300 px-5 py-2 text-slate-600">Annuler</a>
    </div>
</form>
<script>
    // N'affiche que les ressources du laboratoire choisi.
    const choix = document.querySelector('[name="laboratory_id"]');
    function filtrer() {
        document.querySelectorAll('[data-lab]').forEach(function (ligne) {
            const visible = !choix.value || ligne.dataset.lab === choix.value;
            ligne.style.display = visible ? '' : 'none';
            ligne.querySelector('input').disabled = !visible;
        });
    }
    choix.addEventListener('change', filtrer);
    filtrer();
</script>
@endsection
