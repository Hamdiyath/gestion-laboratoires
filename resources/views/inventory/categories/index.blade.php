@extends('layouts.app')

@section('title', 'Catégories d’inventaire')

@section('content')
@php($field = 'rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm')
<div class="mb-4"><a href="{{ route('inventory.equipment.index') }}" class="text-sm font-semibold text-[#12805c]">← Inventaire</a><h1 class="mt-2 text-2xl font-bold text-[#0e3b2e]">Catégories d’inventaire</h1><p class="mt-1 text-slate-500">Les catégories désactivées restent associées aux fiches existantes.</p></div>
@if(session('status'))<div class="mb-4 rounded-lg bg-emerald-50 p-3 text-emerald-800" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="mb-4 rounded-lg bg-red-50 p-3 text-red-800">@foreach($errors->all() as $message)<p>{{ $message }}</p>@endforeach</div>@endif
@if ($canWrite ?? false)
<form method="POST" action="{{ route('inventory.categories.store') }}" class="mb-5 flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4">@csrf
    <label class="grid gap-1 text-xs text-slate-600">Type<select name="type" required class="{{ $field }}"><option value="">Choisir</option>@foreach($types as $type)<option value="{{ $type->value }}" @selected(old('type') === $type->value)>{{ $type->label() }}</option>@endforeach</select></label>
    <label class="grid min-w-60 flex-1 gap-1 text-xs text-slate-600">Nom de la catégorie<input name="name" required maxlength="100" value="{{ old('name') }}" class="{{ $field }}"></label>
    <button class="rounded-lg bg-[#12805c] px-5 py-2 font-bold text-white">Ajouter</button>
</form>
@endif
<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white p-4"><table class="w-full text-left"><thead class="bg-[#f4f7f5] text-xs text-slate-500"><tr><th class="px-3 py-2">Type</th><th class="px-3 py-2">Nom</th><th class="px-3 py-2">État</th><th class="px-3 py-2">Actions</th></tr></thead><tbody>
    @forelse($categories as $category)
        <tr class="border-b border-slate-100"><td class="px-3 py-3">{{ $category->type->label() }}</td><td class="px-3 py-3">@if ($canWrite ?? false)<form method="POST" action="{{ route('inventory.categories.update', $category) }}" class="flex flex-wrap gap-2">@csrf @method('PUT')<input name="name" required maxlength="100" value="{{ $category->name }}" class="{{ $field }}"><button class="text-sm font-semibold text-[#12805c]">Enregistrer</button></form>@else{{ $category->name }}@endif</td><td class="px-3 py-3">{{ $category->is_active ? 'Active' : 'Désactivée' }}</td><td class="px-3 py-3">@if (($canWrite ?? false) && $category->is_active)<form method="POST" action="{{ route('inventory.categories.deactivate', $category) }}" onsubmit="return confirm('Désactiver cette catégorie ?')">@csrf<button class="text-sm text-red-700">Désactiver</button></form>@else—@endif</td></tr>
    @empty<tr><td colspan="4" class="px-3 py-6 text-center text-slate-500">Aucune catégorie enregistrée.</td></tr>@endforelse
</tbody></table></div>
@endsection
