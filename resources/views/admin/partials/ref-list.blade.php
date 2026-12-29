@include('admin.partials.tabs')
@php($field = 'rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl font-bold text-[#0e3b2e]">{{ $title }}</h1>
    <a href="{{ route($base.'.create') }}" class="rounded-lg bg-[#12805c] px-5 py-2 font-bold text-white">Ajouter</a>
</div>

@if(session('status'))
    <p role="status" class="mb-4 rounded-lg bg-emerald-100 px-4 py-3 text-emerald-800">{{ session('status') }}</p>
@endif
@if($errors->any())
    <p role="alert" class="mb-4 rounded-lg bg-red-100 px-4 py-3 text-red-700">{{ $errors->first() }}</p>
@endif

<form method="GET" action="{{ route($base.'.index') }}" class="mb-4 flex flex-wrap gap-3 rounded-xl border border-slate-200 bg-white p-4">
    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" aria-label="Rechercher" placeholder="Nom ou code" class="{{ $field }}">
    <select name="is_active" aria-label="État" class="{{ $field }}">
        <option value="">Tous les états</option>
        <option value="1" @selected(($filters['is_active'] ?? '') === '1')>Actif</option>
        <option value="0" @selected(($filters['is_active'] ?? '') === '0')>Inactif</option>
    </select>
    <button class="rounded-lg border border-[#12805c] px-5 py-2 font-bold text-[#12805c]">Filtrer</button>
</form>

<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white p-4">
    <table class="w-full text-left">
        <thead class="bg-[#f4f7f5] text-xs text-slate-500">
            <tr>
                @foreach([...array_keys($columns), 'État', 'Actions'] as $heading)
                    <th class="px-3 py-2">{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($items as $item)
                <tr class="border-b border-slate-100">
                    @foreach($columns as $value)
                        <td class="px-3 py-3">{{ $value($item) }}</td>
                    @endforeach
                    <td class="px-3 py-3">
                        <span class="rounded-full px-3 py-1 text-xs {{ $item->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700' }}">{{ $item->is_active ? 'Actif' : 'Inactif' }}</span>
                    </td>
                    <td class="px-3 py-3">
                        <div class="flex gap-3 whitespace-nowrap">
                            <a href="{{ route($base.'.edit', $item) }}" class="text-[#12805c]">Modifier</a>
                            <form method="POST" action="{{ route($base.'.status', $item) }}" @if($item->is_active) onsubmit="return confirm('Désactiver cet élément ?')" @endif>
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="is_active" value="{{ $item->is_active ? 0 : 1 }}">
                                <button class="{{ $item->is_active ? 'text-red-600' : 'text-[#12805c]' }}">{{ $item->is_active ? 'Désactiver' : 'Réactiver' }}</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="{{ count($columns) + 2 }}" class="px-3 py-3">Aucun élément.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="mt-3">{{ $items->links() }}</div>
</div>
