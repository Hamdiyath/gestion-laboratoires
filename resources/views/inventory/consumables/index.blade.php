@extends('layouts.app')

@section('title', 'Consommables')

@section('content')
@php($field = 'rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div><h1 class="text-2xl font-bold text-[#0e3b2e]">Consommables</h1><p class="mt-1 text-slate-500">Suivi des quantités, seuils d’alerte et péremptions.</p></div>
    <div class="flex gap-2"><a href="{{ route('inventory.categories.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 font-semibold text-slate-700">Catégories</a><a href="{{ route('inventory.excel.index') }}" class="rounded-lg border border-[#12805c] px-4 py-2 font-semibold text-[#12805c]">Import / Export Excel</a>@if ($canWrite ?? false)<a href="{{ route('inventory.consumables.create') }}" class="rounded-lg bg-[#12805c] px-4 py-2 font-bold text-white">Ajouter un consommable</a>@endif</div>
</div>
@if(session('status'))<div class="mb-4 rounded-lg bg-emerald-50 p-3 text-emerald-800" role="status">{{ session('status') }}</div>@endif
<form method="GET" class="mb-4 flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4">
    <label class="grid gap-1 text-xs text-slate-600">Recherche<input type="search" name="search" value="{{ $filters['search'] ?? '' }}" class="{{ $field }}" placeholder="Nom"></label>
    <label class="grid gap-1 text-xs text-slate-600">Laboratoire<select name="laboratory_id" class="{{ $field }}"><option value="">Tous</option>@foreach($laboratories as $laboratory)<option value="{{ $laboratory->id }}" @selected(($filters['laboratory_id'] ?? '') == $laboratory->id)>{{ $laboratory->name }}</option>@endforeach</select></label>
    <label class="grid gap-1 text-xs text-slate-600">Catégorie<select name="category_id" class="{{ $field }}"><option value="">Toutes</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(($filters['category_id'] ?? '') == $category->id)>{{ $category->name }}</option>@endforeach</select></label>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="low_stock" value="1" @checked(($filters['low_stock'] ?? false) == true)> Stock bas</label>
    <button class="rounded-lg border border-[#12805c] px-5 py-2 font-semibold text-[#12805c]">Filtrer</button>
    @if($filters !== [])<a href="{{ route('inventory.consumables.index') }}" class="px-2 py-2 text-slate-600">Effacer</a>@endif
</form>
<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white p-4">
    <table class="w-full text-left">
        <thead class="bg-[#f4f7f5] text-xs text-slate-500"><tr><th class="px-3 py-2">Consommable</th><th class="px-3 py-2">Laboratoire</th><th class="px-3 py-2">Catégorie</th><th class="px-3 py-2">Stock restant</th><th class="px-3 py-2">Seuil</th><th class="px-3 py-2">Péremption</th><th class="px-3 py-2">Actions</th></tr></thead>
        <tbody>
            @forelse($consumables as $item)
                <tr class="border-b border-slate-100">
                    <td class="px-3 py-3"><a class="font-semibold text-[#12805c]" href="{{ route('inventory.consumables.show', $item) }}">{{ $item->name }}</a><div class="text-xs text-slate-500">{{ $item->unit->name }} ({{ $item->unit->symbol }})</div></td>
                    <td class="px-3 py-3">{{ $item->laboratory->name }}</td><td class="px-3 py-3">{{ $item->category?->name ?? '—' }}</td>
                    <td class="px-3 py-3 font-semibold {{ $item->quantity <= $item->alert_threshold ? 'text-amber-700' : '' }}">{{ number_format($item->quantity, 3, ',', ' ') }} {{ $item->unit->symbol }}</td>
                    <td class="px-3 py-3">{{ number_format($item->alert_threshold, 3, ',', ' ') }}</td><td class="px-3 py-3">{{ $item->expires_at?->format('d/m/Y') ?? '—' }}</td>
                    <td class="whitespace-nowrap px-3 py-3"><a href="{{ route('inventory.consumables.show', $item) }}" class="font-semibold text-[#12805c]">Stock</a>@if ($canWrite ?? false)<a href="{{ route('inventory.consumables.edit', $item) }}" class="ml-3 text-slate-600">Modifier</a>@endif</td>
                </tr>
            @empty<tr><td colspan="7" class="px-3 py-8 text-center text-slate-500">Aucun consommable ne correspond à ces critères.</td></tr>@endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $consumables->links() }}</div>
@endsection
