<x-layouts.app :title="$equipment->name">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <a href="{{ route('equipment.index') }}" class="text-sm text-slate-500 hover:text-slate-900">&larr; Inventaire</a>
            <div class="mt-1 flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-semibold tracking-tight">{{ $equipment->name }}</h1>
                <x-equipment-status :status="$equipment->status" />
            </div>
            <p class="text-sm text-slate-500">{{ $equipment->inventory_code }} · {{ $equipment->laboratory->name }}</p>
        </div>
        <div class="flex gap-2">
            @if ($canReportIncident)
                @can('create', App\Models\Incident::class)
                    <a href="{{ route('incidents.create', ['equipment' => $equipment->id]) }}" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-50">Signaler un incident</a>
                @endcan
            @endif
            @can('update', $equipment)
                <a href="{{ route('equipment.edit', $equipment) }}" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Modifier</a>
            @endcan
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:order-2">
            @if ($equipment->photo_path)
                <img src="{{ route('equipment.photo', $equipment) }}" alt="Photo : {{ $equipment->name }}" class="aspect-square w-full rounded-lg border border-slate-200 bg-white object-cover">
            @else
                <div class="flex aspect-square w-full items-center justify-center rounded-lg border border-dashed border-slate-300 bg-white text-sm text-slate-400">Pas de photo</div>
            @endif
        </div>

        <div class="space-y-6 lg:col-span-2">
            <section class="rounded-lg border border-slate-200 bg-white p-6">
                <h2 class="mb-4 text-sm font-semibold uppercase tracking-wide text-slate-500">Fiche</h2>
                @php
                    $details = [
                        'Catégorie' => $equipment->category,
                        'Fabricant' => $equipment->manufacturer,
                        'Modèle' => $equipment->model,
                        'Année de fabrication' => $equipment->manufacture_year,
                        'Numéro de série' => $equipment->serial_number,
                        'Date d\'acquisition' => $equipment->acquired_on?->format('d/m/Y'),
                        'Laboratoire' => $equipment->laboratory->name.' ('.$equipment->laboratory->department->name.')',
                        'Emplacement' => $equipment->location,
                    ];
                @endphp
                <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                    @foreach ($details as $label => $value)
                        <div>
                            <dt class="text-slate-500">{{ $label }}</dt>
                            <dd class="font-medium">{{ $value ?? '—' }}</dd>
                        </div>
                    @endforeach
                    <div class="sm:col-span-2">
                        <dt class="text-slate-500">Caractéristiques techniques</dt>
                        <dd class="whitespace-pre-line">{{ $equipment->specifications ?? '—' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-slate-500">Utilité pédagogique</dt>
                        <dd class="whitespace-pre-line">{{ $equipment->educational_use ?? '—' }}</dd>
                    </div>
                </dl>
            </section>

            <section class="rounded-lg border border-slate-200 bg-white p-6">
                <h2 class="mb-4 text-sm font-semibold uppercase tracking-wide text-slate-500">Incidents</h2>
                @forelse ($incidents as $incident)
                    <a href="{{ route('incidents.show', $incident) }}" class="-mx-2 flex items-center justify-between gap-4 rounded-md px-2 py-2 text-sm hover:bg-slate-50">
                        <span>
                            <span class="font-medium">{{ $incident->type->label() }}</span>
                            <span class="text-slate-500">· constaté le {{ $incident->occurred_on->format('d/m/Y') }} par {{ $incident->reporter->name }}</span>
                        </span>
                        <x-incident-status :status="$incident->status" />
                    </a>
                @empty
                    <p class="text-sm text-slate-500">Aucun incident n'a été déclaré sur ce matériel.</p>
                @endforelse
            </section>
        </div>
    </div>
</x-layouts.app>
