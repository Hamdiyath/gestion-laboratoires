@extends('layouts.app')

@section('title', $equipment->exists ? 'Modifier un matériel' : 'Ajouter un matériel')

@section('content')
@php($field = 'mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm')
<div class="mb-4">
    <a href="{{ route('inventory.equipment.index') }}" class="text-sm font-semibold text-[#123c80]">← Inventaire matériel</a>
    <h1 class="mt-2 text-2xl font-bold text-[#0e1f3b]">{{ $equipment->exists ? 'Modifier la fiche matériel' : 'Ajouter un matériel' }}</h1>
</div>
<form method="POST" action="{{ $equipment->exists ? route('inventory.equipment.update', $equipment) : route('inventory.equipment.store') }}" enctype="multipart/form-data" class="max-w-4xl rounded-xl border border-slate-200 bg-white p-6">
    @csrf
    @if($equipment->exists) @method('PUT') @endif
    @if($errors->any())<div class="mb-4 rounded-lg bg-red-50 p-3 text-red-800"><p class="font-semibold">Corrigez les champs signalés.</p><ul class="mt-1 list-inside list-disc">@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif
    <div class="grid gap-4 md:grid-cols-2">
        <label class="text-xs text-slate-600">Code d’inventaire *<input name="inventory_code" required maxlength="255" value="{{ old('inventory_code', $equipment->inventory_code) }}" class="{{ $field }}">@error('inventory_code')<span class="text-red-700">{{ $message }}</span>@enderror</label>
        <label class="text-xs text-slate-600">Nom du matériel *<input name="name" required maxlength="255" value="{{ old('name', $equipment->name) }}" class="{{ $field }}">@error('name')<span class="text-red-700">{{ $message }}</span>@enderror</label>
        <label class="text-xs text-slate-600">Laboratoire *<select name="laboratory_id" required class="{{ $field }}"><option value="">Choisir</option>@foreach($laboratories as $laboratory)<option value="{{ $laboratory->id }}" @selected(old('laboratory_id', $equipment->laboratory_id) == $laboratory->id)>{{ $laboratory->name }}</option>@endforeach</select>@error('laboratory_id')<span class="text-red-700">{{ $message }}</span>@enderror</label>
        <label class="text-xs text-slate-600">Catégorie<select name="category_id" class="{{ $field }}"><option value="">Sans catégorie</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id', $equipment->category_id) == $category->id)>{{ $category->name }}</option>@endforeach</select>@error('category_id')<span class="text-red-700">{{ $message }}</span>@enderror</label>
        <label class="text-xs text-slate-600">Prix (FCFA)<input type="number" name="price" min="0" step="0.01" value="{{ old('price', $equipment->price) }}" class="{{ $field }}">@error('price')<span class="text-red-700">{{ $message }}</span>@enderror</label>
        <label class="text-xs text-slate-600">Fabricant<input name="manufacturer" maxlength="255" value="{{ old('manufacturer', $equipment->manufacturer) }}" class="{{ $field }}"></label>
        <label class="text-xs text-slate-600">Modèle<input name="model" maxlength="255" value="{{ old('model', $equipment->model) }}" class="{{ $field }}"></label>
        <label class="text-xs text-slate-600">Année de fabrication<input type="number" name="manufacture_year" min="1900" max="{{ now()->year }}" value="{{ old('manufacture_year', $equipment->manufacture_year) }}" class="{{ $field }}"></label>
        <label class="text-xs text-slate-600">Date d’acquisition<input type="date" name="acquired_at" value="{{ old('acquired_at', $equipment->acquired_at?->toDateString()) }}" class="{{ $field }}"></label>
        <label class="text-xs text-slate-600">Emplacement<input name="location" maxlength="255" value="{{ old('location', $equipment->location) }}" class="{{ $field }}"></label>
        <label class="text-xs text-slate-600">État<select name="status" class="{{ $field }}">@foreach(['in_service' => 'En service', 'broken' => 'En panne', 'lost' => 'Perdu ou volé', 'retired' => 'Réformé'] as $value => $label)<option value="{{ $value }}" @selected(old('status', $equipment->status ?? 'in_service') === $value)>{{ $label }}</option>@endforeach</select>@error('status')<span class="text-red-700">{{ $message }}</span>@enderror</label>
        <label class="text-xs text-slate-600 md:col-span-2">Caractéristiques techniques<textarea name="specifications" rows="3" class="{{ $field }}">{{ old('specifications', $equipment->specifications) }}</textarea></label>
        <label class="text-xs text-slate-600 md:col-span-2">Utilité pédagogique<textarea name="educational_use" rows="3" class="{{ $field }}">{{ old('educational_use', $equipment->educational_use) }}</textarea></label>
        <label class="text-xs text-slate-600 md:col-span-2">Photo (JPG, PNG ou WebP, 4 Mo maximum)<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="{{ $field }}">@error('photo')<span class="text-red-700">{{ $message }}</span>@enderror</label>
        @if($equipment->photo_url)<div class="md:col-span-2"><img src="{{ $equipment->photo_url }}" alt="Photo de {{ $equipment->name }}" class="max-h-56 rounded-lg object-contain"></div>@endif
    </div>
    <div class="mt-6 flex gap-3"><button class="rounded-lg bg-[#123c80] px-5 py-2 font-bold text-white">{{ $equipment->exists ? 'Enregistrer les modifications' : 'Ajouter à l’inventaire' }}</button><a href="{{ route('inventory.equipment.index') }}" class="rounded-lg border border-slate-300 px-5 py-2">Annuler</a></div>
</form>
@endsection
