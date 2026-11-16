<x-layouts.app title="Matériel durable">
    <div class="mb-4 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Inventaire</h1>
            <p class="text-sm text-slate-500">Le matériel durable de vos laboratoires : moteurs, ordinateurs, appareils de mesure…</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('equipment.export', $filters) }}" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-50">Exporter vers Excel</a>
            @can('create', App\Models\Equipment::class)
                <a href="{{ route('equipment.create') }}" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Ajouter un matériel</a>
            @endcan
        </div>
    </div>

    <x-inventory-tabs active="equipment" />

    <form method="GET" action="{{ route('equipment.index') }}" class="mb-6 grid gap-3 rounded-lg border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="lg:col-span-2">
            <label for="search" class="mb-1 block text-xs font-medium text-slate-500">Recherche</label>
            <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" placeholder="Nom, code d'inventaire ou n° de série"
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
        <div>
            <label for="status" class="mb-1 block text-xs font-medium text-slate-500">État</label>
            <select id="status" name="status" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Tous</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? null) === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="laboratory_id" class="mb-1 block text-xs font-medium text-slate-500">Laboratoire</label>
            <select id="laboratory_id" name="laboratory_id" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Tous</option>
                @foreach ($laboratories as $laboratory)
                    <option value="{{ $laboratory->id }}" @selected((int) ($filters['laboratory_id'] ?? 0) === $laboratory->id)>{{ $laboratory->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end justify-end gap-2 sm:col-span-2 lg:col-span-5">
            @if ($filters !== [])
                <a href="{{ route('equipment.index') }}" class="rounded-md px-3 py-2 text-sm text-slate-500 hover:text-slate-900">Effacer</a>
            @endif
            <button type="submit" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-50">Filtrer</button>
        </div>
    </form>

    @if ($equipment->isEmpty())
        <div class="rounded-lg border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
            <p class="font-medium">Aucun matériel</p>
            <p class="mt-1 text-sm text-slate-500">
                {{ $filters === [] ? 'L\'inventaire est vide : ajoutez un matériel ou importez votre fichier Excel.' : 'Aucun matériel ne correspond à ces filtres.' }}
            </p>
        </div>
    @else
        <p class="mb-2 text-sm text-slate-500">{{ trans_choice(':count matériel|:count matériels', $equipment->total()) }}</p>
        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="w-14 px-4 py-3"><span class="sr-only">Photo</span></th>
                        <th scope="col" class="px-4 py-3">Matériel</th>
                        <th scope="col" class="px-4 py-3">Catégorie</th>
                        <th scope="col" class="px-4 py-3">Laboratoire</th>
                        <th scope="col" class="px-4 py-3">Emplacement</th>
                        <th scope="col" class="px-4 py-3">État</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($equipment as $item)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2">
                                @if ($item->photo_path)
                                    <img src="{{ route('equipment.photo', $item) }}" alt="" loading="lazy" class="size-10 rounded object-cover">
                                @else
                                    <div class="size-10 rounded bg-slate-100"></div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <a href="{{ route('equipment.show', $item) }}" class="font-medium underline-offset-2 hover:underline">{{ $item->name }}</a>
                                <div class="text-xs text-slate-500">{{ $item->inventory_code }}</div>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $item->category ?? '—' }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $item->laboratory->name }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $item->location ?? '—' }}</td>
                            <td class="px-4 py-3"><x-equipment-status :status="$item->status" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $equipment->links() }}</div>
    @endif
</x-layouts.app>
