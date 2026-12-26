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
<h1 class="mb-4 text-2xl font-bold text-[#0e3b2e]">{{ $editing ? 'Modifier le TP '.$session->code : 'Programmer un TP' }}</h1>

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

    <p class="mt-5 text-xs text-slate-500">Les matériels et consommables prévus seront ajoutés quand ces modules seront disponibles.</p>

    <div class="mt-5 flex gap-3">
        <button type="submit" class="rounded-lg bg-[#12805c] px-5 py-2 font-bold text-white">{{ $editing ? 'Enregistrer' : 'Programmer' }}</button>
        <a href="{{ route('tp-sessions.index') }}" class="rounded-lg border border-slate-300 px-5 py-2 text-slate-600">Annuler</a>
    </div>
</form>
@endsection
