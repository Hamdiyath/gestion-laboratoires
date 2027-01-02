@extends('layouts.app')

@section('title', $consumable->exists ? 'Modifier un consommable' : 'Ajouter un consommable')

@section('content')
@php($field = 'mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm')
<div class="mb-4"><a href="{{ route('inventory.consumables.index') }}" class="text-sm font-semibold text-[#123c80]">← Consommables</a><h1 class="mt-2 text-2xl font-bold text-[#0e1f3b]">{{ $consumable->exists ? 'Modifier le consommable' : 'Ajouter un consommable' }}</h1></div>
<form method="POST" action="{{ $consumable->exists ? route('inventory.consumables.update', $consumable) : route('inventory.consumables.store') }}" class="max-w-4xl rounded-xl border border-slate-200 bg-white p-6">
    @csrf @if($consumable->exists) @method('PUT') @endif
    @if($errors->any())<div class="mb-4 rounded-lg bg-red-50 p-3 text-red-800"><p class="font-semibold">Corrigez les champs signalés.</p><ul class="mt-1 list-inside list-disc">@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif
    <div class="grid gap-4 md:grid-cols-2">
        <label class="text-xs text-slate-600 md:col-span-2">Nom du consommable *<input name="name" required maxlength="255" value="{{ old('name', $consumable->name) }}" class="{{ $field }}">@error('name')<span class="text-red-700">{{ $message }}</span>@enderror</label>
        <label class="text-xs text-slate-600">Laboratoire *<select name="laboratory_id" required class="{{ $field }}"><option value="">Choisir</option>@foreach($laboratories as $laboratory)<option value="{{ $laboratory->id }}" @selected(old('laboratory_id', $consumable->laboratory_id) == $laboratory->id)>{{ $laboratory->name }}</option>@endforeach</select>@error('laboratory_id')<span class="text-red-700">{{ $message }}</span>@enderror</label>
        <label class="text-xs text-slate-600">Unité *<select name="unit_id" required class="{{ $field }}"><option value="">Choisir</option>@foreach($units as $unit)<option value="{{ $unit->id }}" @selected(old('unit_id', $consumable->unit_id) == $unit->id)>{{ $unit->name }} ({{ $unit->symbol }})</option>@endforeach</select>@error('unit_id')<span class="text-red-700">{{ $message }}</span>@enderror</label>
        <label class="text-xs text-slate-600">Catégorie<select name="category_id" class="{{ $field }}"><option value="">Sans catégorie</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id', $consumable->category_id) == $category->id)>{{ $category->name }}</option>@endforeach</select>@error('category_id')<span class="text-red-700">{{ $message }}</span>@enderror</label>
        @unless($consumable->exists)
            <label class="text-xs text-slate-600">Stock initial<input type="number" name="quantity" min="0" step="0.001" value="{{ old('quantity', 0) }}" class="{{ $field }}">@error('quantity')<span class="text-red-700">{{ $message }}</span>@enderror</label>
        @else
            <div class="text-xs text-slate-600">Stock actuel<div class="mt-1 rounded-lg bg-slate-50 px-3 py-2 text-sm font-semibold">{{ number_format($consumable->quantity, 3, ',', ' ') }} {{ $consumable->unit->symbol }} <a href="{{ route('inventory.consumables.show', $consumable) }}" class="ml-2 text-[#123c80]">Gérer les mouvements</a></div></div>
        @endunless
        <label class="text-xs text-slate-600">Seuil d’alerte<input type="number" name="alert_threshold" min="0" step="0.001" value="{{ old('alert_threshold', $consumable->alert_threshold ?? 0) }}" class="{{ $field }}">@error('alert_threshold')<span class="text-red-700">{{ $message }}</span>@enderror</label>
        <label class="text-xs text-slate-600">Date de péremption<input type="date" name="expires_at" value="{{ old('expires_at', $consumable->expires_at?->toDateString()) }}" class="{{ $field }}">@error('expires_at')<span class="text-red-700">{{ $message }}</span>@enderror</label>
    </div>
    <div class="mt-6 flex gap-3"><button class="rounded-lg bg-[#123c80] px-5 py-2 font-bold text-white">{{ $consumable->exists ? 'Enregistrer les modifications' : 'Ajouter à l’inventaire' }}</button><a href="{{ route('inventory.consumables.index') }}" class="rounded-lg border border-slate-300 px-5 py-2">Annuler</a></div>
</form>
@endsection
