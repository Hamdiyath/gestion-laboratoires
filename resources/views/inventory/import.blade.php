<x-layouts.app title="Import Excel">
    <div class="mb-4">
        <h1 class="text-2xl font-semibold tracking-tight">Inventaire</h1>
        <p class="text-sm text-slate-500">Reprenez votre inventaire existant depuis un fichier Excel.</p>
    </div>

    <x-inventory-tabs active="import" />

    @php($report = session('importReport'))

    @if ($report)
        <section role="alert" class="mb-6 rounded-lg border border-red-200 bg-white">
            <div class="border-b border-red-100 bg-red-50 px-4 py-3 text-sm text-red-800">
                <p class="font-medium">Le fichier « {{ $report['file_name'] }} » n'a pas été importé.</p>
                <p>
                    {{ trans_choice(':count problème à corriger|:count problèmes à corriger', $report['total']) }} :
                    rien n'a été enregistré. Corrigez le fichier puis envoyez-le à nouveau.
                </p>
            </div>
            <div class="max-h-96 overflow-y-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="sticky top-0 bg-white text-left text-xs font-medium uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="w-20 px-4 py-2">Ligne</th>
                            <th scope="col" class="w-56 px-4 py-2">Colonne</th>
                            <th scope="col" class="px-4 py-2">Problème</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($report['errors'] as $error)
                            <tr>
                                <td class="px-4 py-2 tabular-nums">{{ $error['line'] }}</td>
                                <td class="px-4 py-2 text-slate-600">{{ $error['column'] ?? '—' }}</td>
                                <td class="px-4 py-2">{{ $error['message'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($report['total'] > count($report['errors']))
                <p class="border-t border-slate-100 px-4 py-2 text-xs text-slate-500">
                    Seuls les {{ count($report['errors']) }} premiers problèmes sont affichés.
                </p>
            @endif
        </section>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('inventory.import.store') }}" enctype="multipart/form-data" class="space-y-5 rounded-lg border border-slate-200 bg-white p-6 lg:col-span-2">
            @csrf

            <fieldset>
                <legend class="mb-2 text-sm font-medium">Que contient le fichier ?</legend>
                <div class="flex flex-wrap gap-3">
                    @foreach ($kinds as $kind)
                        <label class="flex flex-1 cursor-pointer items-center gap-2 rounded-md border border-slate-300 px-3 py-2 text-sm has-[:checked]:border-slate-900 has-[:checked]:bg-slate-50">
                            <input type="radio" name="kind" value="{{ $kind->value }}" required @checked(old('kind', $selectedKind->value) === $kind->value)>
                            {{ $kind->label() }}
                        </label>
                    @endforeach
                </div>
                @error('kind')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </fieldset>

            <div>
                <label for="laboratory_id" class="mb-1 block text-sm font-medium">Laboratoire de destination</label>
                <select id="laboratory_id" name="laboratory_id" required class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    @if ($laboratories->count() > 1)
                        <option value="">Choisir un laboratoire…</option>
                    @endif
                    @foreach ($laboratories as $laboratory)
                        <option value="{{ $laboratory->id }}" @selected((int) old('laboratory_id') === $laboratory->id)>{{ $laboratory->name }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-slate-500">Toutes les lignes du fichier seront rattachées à ce laboratoire.</p>
                @error('laboratory_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="file" class="mb-1 block text-sm font-medium">Fichier Excel (.xlsx)</label>
                <input id="file" name="file" type="file" required accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                       class="block text-sm file:mr-3 file:rounded-md file:border file:border-slate-300 file:bg-white file:px-3 file:py-1.5 file:text-sm file:font-medium hover:file:bg-slate-50">
                <p class="mt-1 text-xs text-slate-500">10 Mo et {{ number_format(\App\Services\Inventory\InventoryImport::MAX_ROWS, 0, ',', ' ') }} lignes au plus.</p>
                @error('file')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex justify-end border-t border-slate-100 pt-5">
                <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Vérifier le fichier</button>
            </div>
        </form>

        <aside class="space-y-4 text-sm">
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <h2 class="mb-2 font-medium">1. Partir du modèle</h2>
                <p class="mb-3 text-slate-600">La première ligne doit contenir les noms de colonnes du modèle, dans n'importe quel ordre.</p>
                <div class="space-y-2">
                    @foreach ($kinds as $kind)
                        <a href="{{ route('inventory.template', $kind) }}" class="block rounded-md border border-slate-300 px-3 py-2 font-medium hover:bg-slate-50">Modèle · {{ $kind->label() }}</a>
                    @endforeach
                </div>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-4 text-slate-600">
                <h2 class="mb-2 font-medium text-slate-900">2. Vérifier, puis confirmer</h2>
                <p>Le fichier est d'abord vérifié ligne par ligne. Vous voyez ensuite ce qui sera importé, et rien n'est enregistré avant votre confirmation.</p>
                <p class="mt-2">Dates acceptées : 15/09/2022 ou 2022-09-15.</p>
            </div>
        </aside>
    </div>
</x-layouts.app>
