<x-layouts.app title="Déclarer un incident">
    <div class="mb-6">
        <a href="{{ route('incidents.index') }}" class="text-sm text-slate-500 hover:text-slate-900">&larr; Incidents</a>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight">Déclarer un incident</h1>
        <p class="text-sm text-slate-500">Le matériel sera marqué en panne ou volé jusqu'à la résolution.</p>
    </div>

    <form method="POST" action="{{ route('incidents.store') }}" class="max-w-2xl space-y-6 rounded-lg border border-slate-200 bg-white p-6">
        @csrf

        <div>
            <label for="equipment_id" class="mb-1 block text-sm font-medium">Matériel concerné</label>
            <select id="equipment_id" name="equipment_id" required class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Choisir un matériel…</option>
                @foreach ($equipmentOptions->groupBy('laboratory.name') as $laboratoryName => $laboratoryEquipment)
                    <optgroup label="{{ $laboratoryName }}">
                        @foreach ($laboratoryEquipment as $equipment)
                            <option value="{{ $equipment->id }}" @selected((int) old('equipment_id', $selectedEquipmentId) === $equipment->id)>
                                {{ $equipment->name }} — {{ $equipment->inventory_code }} ({{ $equipment->status->label() }})
                            </option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
            @error('equipment_id')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <fieldset>
            <legend class="mb-2 text-sm font-medium">Type d'incident</legend>
            <div class="flex gap-3">
                @foreach ($types as $type)
                    <label class="flex flex-1 cursor-pointer items-center gap-2 rounded-md border border-slate-300 px-3 py-2 text-sm has-[:checked]:border-slate-900 has-[:checked]:bg-slate-50">
                        <input type="radio" name="type" value="{{ $type->value }}" @checked(old('type') === $type->value) required>
                        {{ $type->label() }}
                    </label>
                @endforeach
            </div>
            @error('type')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </fieldset>

        <div>
            <label for="occurred_on" class="mb-1 block text-sm font-medium">Date du constat</label>
            <input id="occurred_on" name="occurred_on" type="date" value="{{ old('occurred_on', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required
                   class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            @error('occurred_on')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="description" class="mb-1 block text-sm font-medium">Nature du problème</label>
            <textarea id="description" name="description" rows="5" required maxlength="2000"
                      placeholder="Ce qui a été constaté, dans quelles circonstances, par qui…"
                      class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">{{ old('description') }}</textarea>
            @error('description')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('incidents.index') }}" class="rounded-md px-4 py-2 text-sm text-slate-600 hover:text-slate-900">Annuler</a>
            <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Déclarer l'incident</button>
        </div>
    </form>
</x-layouts.app>
