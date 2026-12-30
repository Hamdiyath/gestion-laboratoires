@extends('layouts.app')

@section('title', 'Déclarer un incident')

@section('content')
@php($field = 'mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm')
<div class="mb-4"><a href="{{ route('incidents.index') }}" class="text-sm font-semibold text-[#12805c]">← Incidents</a><h1 class="mt-2 text-2xl font-bold text-[#0e3b2e]">Déclarer un incident</h1><p class="mt-1 text-slate-500">Les champs marqués d’un astérisque sont obligatoires.</p></div>
<form method="POST" action="{{ route('incidents.store') }}" enctype="multipart/form-data" class="max-w-3xl rounded-xl border border-slate-200 bg-white p-6">
    @csrf
    @if($errors->any())<div class="mb-4 rounded-lg bg-red-50 p-3 text-red-800"><p class="font-semibold">La déclaration n’a pas pu être enregistrée.</p><ul class="mt-1 list-inside list-disc">@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif
    <div class="grid gap-4 md:grid-cols-2">
        @if($canBrowseInventory)
            <label class="text-xs text-slate-600 md:col-span-2">Matériel concerné *<select name="equipment_id" required class="{{ $field }}"><option value="">Choisir le matériel</option>@foreach($equipmentOptions as $equipment)<option value="{{ $equipment->id }}" @selected(old('equipment_id', $selectedEquipmentId) == $equipment->id)>{{ $equipment->inventory_code }} · {{ $equipment->name }} — {{ $equipment->laboratory->name }}</option>@endforeach</select>@error('equipment_id')<span class="text-red-700">{{ $message }}</span>@enderror</label>
        @else
            <label class="text-xs text-slate-600 md:col-span-2">Code d’inventaire du matériel *<input name="equipment_code" required maxlength="255" value="{{ old('equipment_code') }}" class="{{ $field }}">@error('equipment_code')<span class="text-red-700">{{ $message }}</span>@enderror</label>
        @endif
        <label class="text-xs text-slate-600">Type d’incident *<select name="type" required class="{{ $field }}"><option value="">Choisir</option>@foreach($types as $type)<option value="{{ $type->value }}" @selected(old('type') === $type->value)>{{ $type->label() }}</option>@endforeach</select>@error('type')<span class="text-red-700">{{ $message }}</span>@enderror</label>
        <label class="text-xs text-slate-600">Gravité<select name="severity" class="{{ $field }}">@foreach($severities as $severity)<option value="{{ $severity->value }}" @selected(old('severity', 'medium') === $severity->value)>{{ $severity->label() }}</option>@endforeach</select>@error('severity')<span class="text-red-700">{{ $message }}</span>@enderror</label>
        <label class="text-xs text-slate-600">Date du constat *<input type="date" name="occurred_on" required max="{{ today()->toDateString() }}" value="{{ old('occurred_on', today()->toDateString()) }}" class="{{ $field }}">@error('occurred_on')<span class="text-red-700">{{ $message }}</span>@enderror</label>
        <label class="text-xs text-slate-600 md:col-span-2">Description du problème *<textarea name="description" required minlength="20" maxlength="2000" rows="5" class="{{ $field }}">{{ old('description') }}</textarea><span class="mt-1 block text-xs text-slate-500">Décrivez les circonstances et les effets constatés (20 caractères minimum).</span>@error('description')<span class="text-red-700">{{ $message }}</span>@enderror</label>
        <label class="text-xs text-slate-600 md:col-span-2">Photos (jusqu’à 5 images JPG, PNG ou WebP de 4 Mo maximum chacune)<input type="file" name="pictures[]" multiple accept="image/jpeg,image/png,image/webp" class="{{ $field }}">@error('pictures.*')<span class="text-red-700">{{ $message }}</span>@enderror</label>
    </div>
    <div class="mt-6 flex gap-3"><button class="rounded-lg bg-[#12805c] px-5 py-2 font-bold text-white">Enregistrer la déclaration</button><a href="{{ route('incidents.index') }}" class="rounded-lg border border-slate-300 px-5 py-2">Annuler</a></div>
</form>
@endsection
