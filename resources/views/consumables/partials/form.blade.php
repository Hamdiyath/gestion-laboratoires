{{-- Shared by the add and edit pages. Expects $consumable, $laboratories, $categories. --}}
@php($input = 'w-full rounded-md border border-slate-300 px-3 py-2 text-sm')

@csrf

<div class="grid gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="name" class="mb-1 block text-sm font-medium">Nom <span class="text-red-600">*</span></label>
        <input id="name" name="name" value="{{ old('name', $consumable->name) }}" required placeholder="Ex. Fil de cuivre 1,5 mm²" class="{{ $input }}">
        @error('name')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="category" class="mb-1 block text-sm font-medium">Catégorie</label>
        <input id="category" name="category" list="category-options" value="{{ old('category', $consumable->category) }}" class="{{ $input }}">
        <datalist id="category-options">
            @foreach ($categories as $category)
                <option value="{{ $category }}"></option>
            @endforeach
        </datalist>
        @error('category')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="laboratory_id" class="mb-1 block text-sm font-medium">Laboratoire <span class="text-red-600">*</span></label>
        <select id="laboratory_id" name="laboratory_id" required class="{{ $input }}">
            @if ($laboratories->count() > 1)
                <option value="">Choisir un laboratoire…</option>
            @endif
            @foreach ($laboratories as $laboratory)
                <option value="{{ $laboratory->id }}" @selected((int) old('laboratory_id', $consumable->laboratory_id) === $laboratory->id)>{{ $laboratory->name }}</option>
            @endforeach
        </select>
        @error('laboratory_id')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="quantity" class="mb-1 block text-sm font-medium">Quantité en stock <span class="text-red-600">*</span></label>
        <input id="quantity" name="quantity" type="number" step="0.01" min="0" required value="{{ old('quantity', $consumable->quantity === null ? null : (float) $consumable->quantity) }}" class="{{ $input }}">
        @error('quantity')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="unit" class="mb-1 block text-sm font-medium">Unité <span class="text-red-600">*</span></label>
        <input id="unit" name="unit" list="unit-options" required maxlength="20" value="{{ old('unit', $consumable->unit) }}" placeholder="m, L, pièces, boîtes…" class="{{ $input }}">
        <datalist id="unit-options">
            @foreach (['pièces', 'm', 'L', 'mL', 'kg', 'g', 'boîtes', 'paquets', 'bobines'] as $unit)
                <option value="{{ $unit }}"></option>
            @endforeach
        </datalist>
        @error('unit')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="alert_threshold" class="mb-1 block text-sm font-medium">Seuil d'alerte</label>
        <input id="alert_threshold" name="alert_threshold" type="number" step="0.01" min="0" value="{{ old('alert_threshold', $consumable->alert_threshold === null ? null : (float) $consumable->alert_threshold) }}" class="{{ $input }}">
        <p class="mt-1 text-xs text-slate-500">Le stock est signalé « faible » à cette quantité ou en dessous.</p>
        @error('alert_threshold')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="expires_on" class="mb-1 block text-sm font-medium">Date de péremption</label>
        <input id="expires_on" name="expires_on" type="date" value="{{ old('expires_on', $consumable->expires_on?->toDateString()) }}" class="{{ $input }}">
        @error('expires_on')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="location" class="mb-1 block text-sm font-medium">Emplacement</label>
        <input id="location" name="location" value="{{ old('location', $consumable->location) }}" class="{{ $input }}">
        @error('location')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
</div>
