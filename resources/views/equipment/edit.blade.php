<x-layouts.app :title="'Modifier · '.$equipment->name">
    <div class="mb-6">
        <a href="{{ route('equipment.show', $equipment) }}" class="text-sm text-slate-500 hover:text-slate-900">&larr; {{ $equipment->name }}</a>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight">Modifier la fiche</h1>
        <p class="text-sm text-slate-500">L'état du matériel (en panne, volé…) se met à jour par les incidents.</p>
    </div>

    <form method="POST" action="{{ route('equipment.update', $equipment) }}" enctype="multipart/form-data" class="max-w-3xl space-y-6 rounded-lg border border-slate-200 bg-white p-6">
        @method('PUT')
        @include('equipment.partials.form')

        <div class="flex justify-end gap-3 border-t border-slate-100 pt-6">
            <a href="{{ route('equipment.show', $equipment) }}" class="rounded-md px-4 py-2 text-sm text-slate-600 hover:text-slate-900">Annuler</a>
            <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Enregistrer</button>
        </div>
    </form>
</x-layouts.app>
