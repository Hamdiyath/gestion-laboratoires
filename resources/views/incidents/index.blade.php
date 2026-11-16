<x-layouts.app title="Incidents">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Incidents</h1>
            <p class="text-sm text-slate-500">Pannes et vols du matériel de vos laboratoires.</p>
        </div>
        @can('create', App\Models\Incident::class)
            <a href="{{ route('incidents.create') }}" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Déclarer un incident</a>
        @endcan
    </div>

    <form method="GET" action="{{ route('incidents.index') }}" class="mb-6 grid gap-3 rounded-lg border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-6">
        <div class="lg:col-span-2">
            <label for="search" class="mb-1 block text-xs font-medium text-slate-500">Matériel</label>
            <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" placeholder="Nom ou code d'inventaire"
                   class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label for="status" class="mb-1 block text-xs font-medium text-slate-500">Statut</label>
            <select id="status" name="status" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Tous</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? null) === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="type" class="mb-1 block text-xs font-medium text-slate-500">Type</label>
            <select id="type" name="type" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Tous</option>
                @foreach ($types as $type)
                    <option value="{{ $type->value }}" @selected(($filters['type'] ?? null) === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="lg:col-span-2">
            <label for="laboratory_id" class="mb-1 block text-xs font-medium text-slate-500">Laboratoire</label>
            <select id="laboratory_id" name="laboratory_id" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Tous</option>
                @foreach ($laboratories as $laboratory)
                    <option value="{{ $laboratory->id }}" @selected((int) ($filters['laboratory_id'] ?? 0) === $laboratory->id)>{{ $laboratory->name }} ({{ $laboratory->code }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="from" class="mb-1 block text-xs font-medium text-slate-500">Constaté du</label>
            <input id="from" name="from" type="date" value="{{ $filters['from'] ?? '' }}" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label for="to" class="mb-1 block text-xs font-medium text-slate-500">au</label>
            <input id="to" name="to" type="date" value="{{ $filters['to'] ?? '' }}" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
            @error('to')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-4 lg:justify-end">
            @if ($filters !== [])
                <a href="{{ route('incidents.index') }}" class="rounded-md px-3 py-2 text-sm text-slate-500 hover:text-slate-900">Effacer</a>
            @endif
            <button type="submit" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-50">Filtrer</button>
        </div>
    </form>

    @if ($incidents->isEmpty())
        <div class="rounded-lg border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
            <p class="font-medium">Aucun incident</p>
            <p class="mt-1 text-sm text-slate-500">
                {{ $filters === [] ? 'Aucune panne ni aucun vol n\'a été déclaré dans vos laboratoires.' : 'Aucun incident ne correspond à ces filtres.' }}
            </p>
        </div>
    @else
        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-3">N°</th>
                        <th scope="col" class="px-4 py-3">Matériel</th>
                        <th scope="col" class="px-4 py-3">Laboratoire</th>
                        <th scope="col" class="px-4 py-3">Type</th>
                        <th scope="col" class="px-4 py-3">Constaté le</th>
                        <th scope="col" class="px-4 py-3">Statut</th>
                        <th scope="col" class="px-4 py-3">Déclaré par</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($incidents as $incident)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 tabular-nums">
                                <a href="{{ route('incidents.show', $incident) }}" class="font-medium underline-offset-2 hover:underline">#{{ $incident->id }}</a>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ $incident->equipment->name }}</div>
                                <div class="text-xs text-slate-500">{{ $incident->equipment->inventory_code }}</div>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $incident->laboratory->name }}</td>
                            <td class="px-4 py-3">{{ $incident->type->label() }}</td>
                            <td class="px-4 py-3 tabular-nums text-slate-600">{{ $incident->occurred_on->format('d/m/Y') }}</td>
                            <td class="px-4 py-3"><x-incident-status :status="$incident->status" /></td>
                            <td class="px-4 py-3 text-slate-600">{{ $incident->reporter->name }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $incidents->links() }}</div>
    @endif
</x-layouts.app>
