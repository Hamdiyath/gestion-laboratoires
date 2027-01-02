@extends('layouts.app')

@section('title', $equipment->name)

@section('content')
<div class="mb-4"><a href="{{ route('inventory.equipment.index') }}" class="text-sm font-semibold text-[#12805c]">← Inventaire matériel</a></div>
@if(session('status'))<div class="mb-4 rounded-lg bg-emerald-50 p-3 text-emerald-800" role="status">{{ session('status') }}</div>@endif
<div class="mb-4 flex flex-wrap items-start justify-between gap-3"><div><p class="font-mono text-sm text-slate-500">{{ $equipment->inventory_code }}</p><h1 class="mt-1 text-2xl font-bold text-[#0e3b2e]">{{ $equipment->name }}</h1><p class="mt-1 text-slate-600">{{ $equipment->laboratory->name }}</p></div>@if ($canWrite ?? false)<a href="{{ route('inventory.equipment.edit', $equipment) }}" class="rounded-lg bg-[#12805c] px-4 py-2 font-bold text-white">Modifier la fiche</a>@endif</div>
<div class="grid gap-4 lg:grid-cols-3">
    <section class="rounded-xl border border-slate-200 bg-white p-5 lg:col-span-2"><h2 class="text-lg font-bold text-[#0e3b2e]">Fiche détaillée</h2>
        <dl class="mt-4 grid gap-4 sm:grid-cols-2">
            <div><dt class="text-xs text-slate-500">Catégorie</dt><dd>{{ $equipment->category?->name ?? '—' }}</dd></div>
            <div><dt class="text-xs text-slate-500">État</dt><dd>{{ ['in_service' => 'En service', 'broken' => 'En panne', 'lost' => 'Perdu ou volé', 'retired' => 'Réformé'][$equipment->status] ?? $equipment->status }}</dd></div>
            <div><dt class="text-xs text-slate-500">Prix</dt><dd>{{ $equipment->price === null ? '—' : number_format((float) $equipment->price, 0, ',', ' ').' FCFA' }}</dd></div>
            <div><dt class="text-xs text-slate-500">Fabricant</dt><dd>{{ $equipment->manufacturer ?? '—' }}</dd></div>
            <div><dt class="text-xs text-slate-500">Modèle</dt><dd>{{ $equipment->model ?? '—' }}</dd></div>
            <div><dt class="text-xs text-slate-500">Année de fabrication</dt><dd>{{ $equipment->manufacture_year ?? '—' }}</dd></div>
            <div><dt class="text-xs text-slate-500">Date d’acquisition</dt><dd>{{ $equipment->acquired_at?->format('d/m/Y') ?? '—' }}</dd></div>
            <div><dt class="text-xs text-slate-500">Emplacement</dt><dd>{{ $equipment->location ?? '—' }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-xs text-slate-500">Caractéristiques techniques</dt><dd class="whitespace-pre-line">{{ $equipment->specifications ?: '—' }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-xs text-slate-500">Utilité pédagogique</dt><dd class="whitespace-pre-line">{{ $equipment->educational_use ?: '—' }}</dd></div>
        </dl>
    </section>
    <aside class="rounded-xl border border-slate-200 bg-white p-5"><h2 class="text-lg font-bold text-[#0e3b2e]">Photo</h2>@if($equipment->photo_url)<img src="{{ $equipment->photo_url }}" alt="Photo de {{ $equipment->name }}" class="mt-3 max-h-80 w-full rounded-lg object-contain">@else<p class="mt-3 text-slate-500">Aucune photo disponible.</p>@endif</aside>
</div>
@endsection
