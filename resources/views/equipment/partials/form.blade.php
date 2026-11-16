{{-- Shared by the add and edit pages. Expects $equipment, $laboratories, $categories. --}}
@php
    $input = 'w-full rounded-md border border-slate-300 px-3 py-2 text-sm';
    $fields = [
        ['inventory_code', 'Code d\'inventaire', 'text', true, 'Ex. INV-00125'],
        ['name', 'Nom', 'text', true, 'Ex. Oscilloscope numérique'],
        ['manufacturer', 'Fabricant', 'text', false, null],
        ['model', 'Modèle', 'text', false, null],
        ['manufacture_year', 'Année de fabrication', 'number', false, null],
        ['serial_number', 'Numéro de série', 'text', false, null],
    ];
@endphp

@csrf

<section class="space-y-4">
    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Identification</h2>

    <div class="grid gap-4 sm:grid-cols-2">
        @foreach ($fields as [$field, $label, $type, $required, $placeholder])
            <div>
                <label for="{{ $field }}" class="mb-1 block text-sm font-medium">{{ $label }} @if ($required)<span class="text-red-600">*</span>@endif</label>
                <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" value="{{ old($field, $equipment->{$field}) }}"
                       @if ($required) required @endif @if ($placeholder) placeholder="{{ $placeholder }}" @endif
                       @if ($type === 'number') min="1900" max="{{ now()->year }}" @endif
                       class="{{ $input }}">
                @error($field)
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        @endforeach

        <div>
            <label for="category" class="mb-1 block text-sm font-medium">Catégorie</label>
            <input id="category" name="category" list="category-options" value="{{ old('category', $equipment->category) }}" class="{{ $input }}"
                   placeholder="Choisir ou saisir une catégorie">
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
            <label for="acquired_on" class="mb-1 block text-sm font-medium">Date d'acquisition</label>
            <input id="acquired_on" name="acquired_on" type="date" max="{{ now()->toDateString() }}"
                   value="{{ old('acquired_on', $equipment->acquired_on?->toDateString()) }}" class="{{ $input }}">
            @error('acquired_on')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>
</section>

<section class="space-y-4 border-t border-slate-100 pt-6">
    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Rattachement</h2>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="laboratory_id" class="mb-1 block text-sm font-medium">Laboratoire <span class="text-red-600">*</span></label>
            <select id="laboratory_id" name="laboratory_id" required class="{{ $input }}">
                @if ($laboratories->count() > 1)
                    <option value="">Choisir un laboratoire…</option>
                @endif
                @foreach ($laboratories as $laboratory)
                    <option value="{{ $laboratory->id }}" @selected((int) old('laboratory_id', $equipment->laboratory_id) === $laboratory->id)>{{ $laboratory->name }}</option>
                @endforeach
            </select>
            @error('laboratory_id')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="location" class="mb-1 block text-sm font-medium">Emplacement</label>
            <input id="location" name="location" value="{{ old('location', $equipment->location) }}" placeholder="Ex. Armoire 3, étagère du haut" class="{{ $input }}">
            @error('location')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>
</section>

<section class="space-y-4 border-t border-slate-100 pt-6">
    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Description</h2>
    <div>
        <label for="specifications" class="mb-1 block text-sm font-medium">Caractéristiques techniques</label>
        <textarea id="specifications" name="specifications" rows="3" maxlength="5000" class="{{ $input }}">{{ old('specifications', $equipment->specifications) }}</textarea>
        @error('specifications')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
    <div>
        <label for="educational_use" class="mb-1 block text-sm font-medium">Utilité pédagogique</label>
        <textarea id="educational_use" name="educational_use" rows="3" maxlength="5000" placeholder="Dans quels TP ou cours ce matériel sert-il ?" class="{{ $input }}">{{ old('educational_use', $equipment->educational_use) }}</textarea>
        @error('educational_use')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
</section>

<section class="space-y-3 border-t border-slate-100 pt-6">
    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">Photo</h2>
    <div class="flex flex-wrap items-start gap-4">
        <img id="photo-preview" alt="Aperçu de la photo" class="size-32 rounded-lg border border-slate-200 object-cover"
             @if ($equipment->photo_path) src="{{ route('equipment.photo', $equipment) }}" @else hidden @endif>
        <div class="space-y-2 text-sm">
            <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" data-photo-preview="#photo-preview"
                   class="block text-sm file:mr-3 file:rounded-md file:border file:border-slate-300 file:bg-white file:px-3 file:py-1.5 file:text-sm file:font-medium hover:file:bg-slate-50">
            <p class="text-slate-500">JPG, PNG ou WebP, 4 Mo au plus.</p>
            @if ($equipment->photo_path)
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="remove_photo" value="1" @checked(old('remove_photo'))>
                    Supprimer la photo actuelle
                </label>
            @endif
            @error('photo')
                <p class="text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>
</section>
