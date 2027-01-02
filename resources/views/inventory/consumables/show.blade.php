@extends('layouts.app')

@section('title', $consumable->name)

@section('content')
@php($field = 'rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div><a href="{{ route('inventory.consumables.index') }}" class="text-sm font-semibold text-[#12805c]">← Consommables</a><h1 class="mt-2 text-2xl font-bold text-[#0e3b2e]">{{ $consumable->name }}</h1><p class="mt-1 text-slate-500">{{ $consumable->laboratory->name }} · {{ $consumable->unit->name }}</p></div>
    @if ($canWrite ?? false)
        <a href="{{ route('inventory.consumables.edit', $consumable) }}" class="rounded-lg border border-[#12805c] px-4 py-2 font-semibold text-[#12805c]">Modifier la fiche</a>
    @endif
</div>
@if(session('status'))<div class="mb-4 rounded-lg bg-emerald-50 p-3 text-emerald-800" role="status">{{ session('status') }}</div>@endif
<section class="mb-5 grid gap-3 sm:grid-cols-3">
    <div class="rounded-xl border border-slate-200 bg-white p-4"><p class="text-xs text-slate-500">Stock restant</p><p class="mt-1 text-xl font-bold {{ $consumable->quantity <= $consumable->alert_threshold ? 'text-amber-700' : 'text-[#0e3b2e]' }}">{{ number_format($consumable->quantity, 3, ',', ' ') }} {{ $consumable->unit->symbol }}</p></div>
    <div class="rounded-xl border border-slate-200 bg-white p-4"><p class="text-xs text-slate-500">Seuil d’alerte</p><p class="mt-1 text-xl font-bold text-[#0e3b2e]">{{ number_format($consumable->alert_threshold, 3, ',', ' ') }} {{ $consumable->unit->symbol }}</p></div>
    <div class="rounded-xl border border-slate-200 bg-white p-4"><p class="text-xs text-slate-500">Péremption</p><p class="mt-1 text-xl font-bold text-[#0e3b2e]">{{ $consumable->expires_at?->format('d/m/Y') ?? 'Non renseignée' }}</p></div>
</section>
@if ($canWrite ?? false)
<form method="POST" action="{{ route('inventory.consumables.movements.store', $consumable) }}" class="mb-5 rounded-xl border border-slate-200 bg-white p-4">
    @csrf<h2 class="mb-3 text-lg font-bold text-[#0e3b2e]">Enregistrer un mouvement de stock</h2>
    @if($errors->any())<div class="mb-3 rounded-lg bg-red-50 p-3 text-red-800">@foreach($errors->all() as $message)<p>{{ $message }}</p>@endforeach</div>@endif
    <div class="flex flex-wrap items-end gap-3">
        <label class="grid gap-1 text-xs text-slate-600">Type<select name="type" required class="{{ $field }}"><option value="entry" @selected(old('type') === 'entry')>Entrée</option><option value="usage" @selected(old('type') === 'usage')>Utilisation / sortie</option></select></label>
        <label class="grid gap-1 text-xs text-slate-600">Quantité ({{ $consumable->unit->symbol }})<input type="number" name="quantity" min="0.001" step="0.001" required value="{{ old('quantity') }}" class="{{ $field }}"></label>
        <label class="grid min-w-56 flex-1 gap-1 text-xs text-slate-600">Motif<input name="note" maxlength="255" value="{{ old('note') }}" class="{{ $field }}"></label>
        <button class="rounded-lg bg-[#12805c] px-5 py-2 font-bold text-white">Enregistrer</button>
    </div>
</form>
@endif
<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white p-4">
    <h2 class="mb-3 text-lg font-bold text-[#0e3b2e]">Historique des mouvements</h2>
    <table class="w-full text-left"><thead class="bg-[#f4f7f5] text-xs text-slate-500"><tr><th class="px-3 py-2">Date</th><th class="px-3 py-2">Mouvement</th><th class="px-3 py-2">Quantité</th><th class="px-3 py-2">Stock après</th><th class="px-3 py-2">Motif</th></tr></thead><tbody>
        @forelse($movements as $movement)<tr class="border-b border-slate-100"><td class="px-3 py-3">{{ $movement->created_at?->format('d/m/Y H:i') }}</td><td class="px-3 py-3">{{ $movement->type === 'entry' ? 'Entrée' : 'Sortie' }}</td><td class="px-3 py-3">{{ number_format($movement->quantity, 3, ',', ' ') }} {{ $consumable->unit->symbol }}</td><td class="px-3 py-3 font-semibold">{{ number_format($movement->stock_after, 3, ',', ' ') }}</td><td class="px-3 py-3">{{ $movement->note ?? '—' }}</td></tr>
        @empty<tr><td colspan="5" class="px-3 py-6 text-center text-slate-500">Aucun mouvement enregistré.</td></tr>@endforelse
    </tbody></table>
</div>
<div class="mt-4">{{ $movements->links() }}</div>
@endsection
