<x-layouts.app title="Consommables">
    <div class="mb-4 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Inventaire</h1>
            <p class="text-sm text-slate-500">Les consommables de vos laboratoires : fils, composants, solutions chimiques…</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('consumables.export', $filters) }}" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-50">Exporter vers Excel</a>
            @can('create', App\Models\Consumable::class)
                <a href="{{ route('consumables.create') }}" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Ajouter un consommable</a>
            @endcan
        </div>
    </div>

    <x-inventory-tabs active="consumables" />

    @if ($lowStockCount > 0 && ! ($filters['low_stock'] ?? false))
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <span>{{ trans_choice(':count consommable est sous son seuil d\'alerte.|:count consommables sont sous leur seuil d\'alerte.', $lowStockCount) }}</span>
            <a href="{{ route('consumables.index', ['low_stock' => 1]) }}" class="font-medium underline underline-offset-2">Les afficher</a>
        </div>
    @endif

    <form method="GET" action="{{ route('consumables.index') }}" class="mb-6 grid gap-3 rounded-lg border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="lg:col-span-2">
            <label for="search" class="mb-1 block text-xs font-medium text-slate-500">Recherche</label>
            <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" placeholder="Nom du consommable"
                   class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label for="category" class="mb-1 block text-xs font-medium text-slate-500">Catégorie</label>
            <select id="category" name="category" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Toutes</option>
                @foreach ($categories as $category)
                    <option value="{{ $category }}" @selected(($filters['category'] ?? null) === $category)>{{ $category }}</option>
                @endforeach
            </select>
        </div>
        <div class="lg:col-span-2">
            <label for="laboratory_id" class="mb-1 block text-xs font-medium text-slate-500">Laboratoire</label>
            <select id="laboratory_id" name="laboratory_id" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Tous</option>
                @foreach ($laboratories as $laboratory)
                    <option value="{{ $laboratory->id }}" @selected((int) ($filters['laboratory_id'] ?? 0) === $laboratory->id)>{{ $laboratory->name }}</option>
                @endforeach
            </select>
        </div>
        <label class="flex items-center gap-2 text-sm sm:col-span-2 lg:col-span-3">
            <input type="checkbox" name="low_stock" value="1" @checked($filters['low_stock'] ?? false)>
            Seulement les stocks faibles
        </label>
        <div class="flex items-end justify-end gap-2 sm:col-span-2">
            @if ($filters !== [])
                <a href="{{ route('consumables.index') }}" class="rounded-md px-3 py-2 text-sm text-slate-500 hover:text-slate-900">Effacer</a>
            @endif
            <button type="submit" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-50">Filtrer</button>
        </div>
    </form>

    @if ($consumables->isEmpty())
        <div class="rounded-lg border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
            <p class="font-medium">Aucun consommable</p>
            <p class="mt-1 text-sm text-slate-500">
                {{ $filters === [] ? 'Ajoutez un consommable ou importez votre fichier Excel.' : 'Aucun consommable ne correspond à ces filtres.' }}
            </p>
        </div>
    @else
        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-3">Consommable</th>
                        <th scope="col" class="px-4 py-3">Laboratoire</th>
                        <th scope="col" class="px-4 py-3 text-right">En stock</th>
                        <th scope="col" class="px-4 py-3">Péremption</th>
                        <th scope="col" class="px-4 py-3"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($consumables as $consumable)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ $consumable->name }}</div>
                                <div class="text-xs text-slate-500">{{ $consumable->category ?? 'Sans catégorie' }}@if ($consumable->location) · {{ $consumable->location }}@endif</div>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $consumable->laboratory->name }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">
                                {{ $consumable->formattedQuantity() }}
                                @if ($consumable->isLowStock())
                                    <span class="ml-1 inline-flex rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-800 ring-1 ring-inset ring-amber-200">Stock faible</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 tabular-nums">
                                @if ($consumable->expires_on)
                                    <span @class(['text-red-700 font-medium' => $consumable->isExpired(), 'text-amber-800' => $consumable->expiresSoon(), 'text-slate-600' => ! $consumable->isExpired() && ! $consumable->expiresSoon()])>
                                        {{ $consumable->expires_on->format('d/m/Y') }}{{ $consumable->isExpired() ? ' · périmé' : '' }}
                                    </span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                @can('update', $consumable)
                                    <a href="{{ route('consumables.edit', $consumable) }}" class="text-sm font-medium underline-offset-2 hover:underline">Modifier</a>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $consumables->links() }}</div>
    @endif
</x-layouts.app>
