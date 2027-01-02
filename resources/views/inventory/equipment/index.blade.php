@extends('layouts.app')

@section('title', 'Matériels')

@section('content')
@php($field = 'rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-[#0e3b2e]">Matériels durables</h1>
        <p class="mt-1 text-slate-500">Inventaire par laboratoire, état et catégorie.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('inventory.categories.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 font-semibold text-slate-700">Catégories</a>
        <a href="{{ route('inventory.excel.index') }}" class="rounded-lg border border-[#12805c] px-4 py-2 font-semibold text-[#12805c]">Import / Export Excel</a>
        @if ($canWrite ?? false)
            <a href="{{ route('inventory.equipment.create') }}" class="rounded-lg bg-[#12805c] px-4 py-2 font-bold text-white">Ajouter un matériel</a>
        @endif
    </div>
</div>

@if (session('status'))
    <div class="mb-4 rounded-lg bg-emerald-50 p-3 text-emerald-800" role="status">{{ session('status') }}</div>
@endif

<form method="GET" class="mb-4 flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4">
    <label class="grid gap-1 text-xs text-slate-600">Recherche
        <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Nom, code ou fabricant" class="{{ $field }}">
    </label>
    <label class="grid gap-1 text-xs text-slate-600">Laboratoire
        <select name="laboratory_id" class="{{ $field }}"><option value="">Tous</option>@foreach($laboratories as $laboratory)<option value="{{ $laboratory->id }}" @selected(($filters['laboratory_id'] ?? '') == $laboratory->id)>{{ $laboratory->name }}</option>@endforeach</select>
    </label>
    <label class="grid gap-1 text-xs text-slate-600">Catégorie
        <select name="category_id" class="{{ $field }}"><option value="">Toutes</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(($filters['category_id'] ?? '') == $category->id)>{{ $category->name }}</option>@endforeach</select>
    </label>
    <label class="grid gap-1 text-xs text-slate-600">État
        <select name="status" class="{{ $field }}"><option value="">Tous</option>@foreach($statuses as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ['in_service' => 'En service', 'broken' => 'En panne', 'lost' => 'Perdu ou volé', 'retired' => 'Réformé'][$status] }}</option>@endforeach</select>
    </label>
    <label class="grid gap-1 text-xs text-slate-600">Par page
        <select name="per_page" class="{{ $field }}">@foreach([20, 50, 100] as $size)<option value="{{ $size }}" @selected(($filters['per_page'] ?? 20) == $size)>{{ $size }}</option>@endforeach</select>
    </label>
    <button class="rounded-lg border border-[#12805c] px-5 py-2 font-semibold text-[#12805c]">Filtrer</button>
    @if ($filters !== [])<a href="{{ route('inventory.equipment.index') }}" class="px-2 py-2 text-slate-600">Effacer</a>@endif
</form>

<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white p-4">
    <table class="w-full text-left">
        <thead class="bg-[#f4f7f5] text-xs text-slate-500"><tr><th class="px-3 py-2">Code</th><th class="px-3 py-2">Matériel</th><th class="px-3 py-2">Laboratoire</th><th class="px-3 py-2">Année</th><th class="px-3 py-2">Prix</th><th class="px-3 py-2">État</th><th class="px-3 py-2">Actions</th></tr></thead>
        <tbody>
            @forelse($equipment as $item)
                <tr class="border-b border-slate-100">
                    <td class="px-3 py-3 font-mono text-xs">{{ $item->inventory_code }}</td>
                    <td class="px-3 py-3 font-medium"><a href="{{ route('inventory.equipment.show', $item) }}" class="text-[#12805c]">{{ $item->name }}</a><div class="text-xs text-slate-500">{{ collect([$item->manufacturer, $item->model, $item->category?->name])->filter()->join(' · ') }}</div></td>
                    <td class="px-3 py-3">{{ $item->laboratory->name }}<div class="text-xs text-slate-500">{{ $item->location ?? 'Emplacement non précisé' }}</div></td>
                    <td class="px-3 py-3">{{ $item->manufacture_year ?? '—' }}</td>
                    <td class="px-3 py-3">{{ $item->price === null ? '—' : number_format((float) $item->price, 0, ',', ' ').' FCFA' }}</td>
                    <td class="px-3 py-3"><span class="rounded-full px-3 py-1 text-xs {{ $item->status === 'in_service' ? 'bg-emerald-100 text-emerald-800' : ($item->status === 'retired' ? 'bg-slate-100 text-slate-700' : 'bg-amber-100 text-amber-800') }}">{{ ['in_service' => 'En service', 'broken' => 'En panne', 'lost' => 'Perdu ou volé', 'retired' => 'Réformé'][$item->status] ?? $item->status }}</span></td>
                    <td class="whitespace-nowrap px-3 py-3">
                        @if ($canWrite ?? false)
                            <a href="{{ route('inventory.equipment.edit', $item) }}" class="font-semibold text-[#12805c]">Modifier</a>
                            @if($item->status !== 'retired')
                                <form method="POST" action="{{ route('inventory.equipment.retire', $item) }}" class="ml-2 inline" onsubmit="return confirm('Réformer définitivement ce matériel ?')">@csrf<button class="text-slate-600">Réformer</button></form>
                            @endif
                        @else
                            <span class="text-slate-400">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-3 py-8 text-center text-slate-500">Aucun matériel ne correspond à ces critères.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $equipment->links() }}</div>
@endsection
