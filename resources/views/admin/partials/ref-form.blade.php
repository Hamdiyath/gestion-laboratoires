@include('admin.partials.tabs')
@php($field = 'mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900')
<h1 class="mb-4 text-2xl font-bold text-[#0e1f3b]">{{ $title }}</h1>

<form method="POST" action="{{ $action }}" class="max-w-3xl rounded-xl border border-slate-200 bg-white p-6">
    @csrf
    @if($method === 'PUT') @method('PUT') @endif
    <p class="mb-4 text-xs text-slate-500">Les champs marqués * sont obligatoires.</p>

    <div class="grid gap-4 md:grid-cols-2">
        @if($full ?? true)
        <label class="text-xs text-slate-500">Nom *
            <input name="name" value="{{ old('name', $values['name'] ?? '') }}" required class="{{ $field }}">
            @error('name')<span class="text-red-600">{{ $message }}</span>@enderror
        </label>
        <label class="text-xs text-slate-500">Code *
            <input name="code" value="{{ old('code', $values['code'] ?? '') }}" required minlength="2" maxlength="{{ $codeMax }}" class="{{ $field }}">
            @error('code')<span class="text-red-600">{{ $message }}</span>@enderror
        </label>

        @foreach($selects as [$name, $label, $multiple, $required, $options])
            <label class="text-xs text-slate-500">{{ $label }}
                <select name="{{ $name }}{{ $multiple ? '[]' : '' }}" @if($multiple) multiple @endif @required($required) class="{{ $field }}">
                    @unless($multiple)<option value="">Choisir</option>@endunless
                    @foreach($options as $id => $text)
                        <option value="{{ $id }}" @selected(in_array($id, (array) old($name, $values[$name] ?? [])))>{{ $text }}</option>
                    @endforeach
                </select>
                @error($name)<span class="text-red-600">{{ $message }}</span>@enderror
            </label>
        @endforeach

        @endif

        @if($withLocation ?? false)
            <label class="text-xs text-slate-500">Localisation
                <input name="location" value="{{ old('location', $values['location'] ?? '') }}" maxlength="255" class="{{ $field }}">
                @error('location')<span class="text-red-600">{{ $message }}</span>@enderror
            </label>
            <label class="text-xs text-slate-500 md:col-span-2">Description
                <textarea name="description" rows="3" class="{{ $field }}">{{ old('description', $values['description'] ?? '') }}</textarea>
                @error('description')<span class="text-red-600">{{ $message }}</span>@enderror
            </label>
        @endif

        @if($withLevel ?? false)
            <label class="text-xs text-slate-500">Niveau *
                <input name="level" value="{{ old('level', $values['level'] ?? '') }}" list="levels" required maxlength="50" class="{{ $field }}">
                <datalist id="levels"><option value="Licence 1"><option value="Licence 2"><option value="Licence 3"></datalist>
                @error('level')<span class="text-red-600">{{ $message }}</span>@enderror
            </label>
        @endif
    </div>

    <div class="mt-5 flex gap-3">
        <button type="submit" class="rounded-lg bg-[#123c80] px-5 py-2 font-bold text-white">Enregistrer</button>
        <a href="{{ route($base.'.index') }}" class="rounded-lg border border-slate-300 px-5 py-2 text-slate-600">Annuler</a>
    </div>
</form>
