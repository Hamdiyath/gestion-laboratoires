@php
    $columns = $kind->columns();
    $shownRows = array_slice($rows, 0, 50, preserve_keys: true);
@endphp

<x-layouts.app title="Confirmer l'import">
    <div class="mb-4">
        <h1 class="text-2xl font-semibold tracking-tight">Inventaire</h1>
    </div>

    <x-inventory-tabs active="import" />

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
        <p>
            <span class="font-medium">« {{ $fileName }} » est valide.</span>
            {{ trans_choice(':count ligne sera ajoutée|:count lignes seront ajoutées', count($rows)) }}
            ({{ mb_strtolower($kind->label()) }}) au <span class="font-medium">{{ $laboratory->name }}</span>.
        </p>
        <div class="flex gap-2">
            <form method="POST" action="{{ route('inventory.import.destroy') }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded-md border border-slate-300 bg-white px-4 py-2 font-medium text-slate-700 hover:bg-slate-50">Annuler</button>
            </form>
            <form method="POST" action="{{ route('inventory.import.confirm') }}">
                @csrf
                <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 font-medium text-white hover:bg-slate-700">Confirmer l'import</button>
            </form>
        </div>
    </div>

    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wide text-slate-500">
                <tr>
                    <th scope="col" class="px-3 py-2">Ligne</th>
                    @foreach ($columns as $label)
                        <th scope="col" class="whitespace-nowrap px-3 py-2">{{ $label }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($shownRows as $line => $row)
                    <tr>
                        <td class="px-3 py-2 tabular-nums text-slate-500">{{ $line }}</td>
                        @foreach (array_keys($columns) as $attribute)
                            <td class="max-w-56 truncate px-3 py-2">{{ $row[$attribute] ?? '' }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if (count($rows) > count($shownRows))
        <p class="mt-2 text-sm text-slate-500">Aperçu des {{ count($shownRows) }} premières lignes sur {{ count($rows) }}.</p>
    @endif
</x-layouts.app>
