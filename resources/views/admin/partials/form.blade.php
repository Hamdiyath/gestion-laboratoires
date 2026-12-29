@include('admin.partials.tabs')
@php($field = 'mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900')
<h1 class="mb-4 text-2xl font-bold text-[#0e1f3b]">{{ isset($values) ? str_replace(['Nouveau ', 'Nouvelle '], 'Modifier : ', $title) : $title }}</h1>
{{-- À relier : method="POST", action, @csrf, type="submit", old() et @error --}}
<form class="max-w-3xl rounded-xl border border-slate-200 bg-white p-6">
    <p class="mb-4 text-xs text-slate-500">Les champs marqués * sont obligatoires.</p>
    <div class="grid gap-4 md:grid-cols-2">
        <label class="text-xs text-slate-500">Nom *
            <input name="name" value="{{ $values['name'] ?? '' }}" required class="{{ $field }}">
        </label>
        <label class="text-xs text-slate-500">Code *
            <input name="code" value="{{ $values['code'] ?? '' }}" required minlength="2" maxlength="{{ $codeMax }}" class="{{ $field }}">
        </label>
        @foreach($selects as [$name, $label, $multiple, $required, $options])
            <label class="text-xs text-slate-500">{{ $label }}
                <select name="{{ $name }}" @if($multiple) multiple @endif @required($required) class="{{ $field }}">
                    @unless($multiple)<option value="">Choisir</option>@endunless
                    @foreach($options as $option)
                        <option @selected(in_array($option, (array) ($values[rtrim($name, '[]')] ?? [])))>{{ $option }}</option>
                    @endforeach
                </select>
            </label>
        @endforeach
        @if($withLocation ?? false)
            <label class="text-xs text-slate-500">Localisation
                <input name="location" value="{{ $values['location'] ?? '' }}" class="{{ $field }}">
            </label>
            <label class="text-xs text-slate-500 md:col-span-2">Description
                <textarea name="description" rows="3" class="{{ $field }}">{{ $values['description'] ?? '' }}</textarea>
            </label>
        @endif
    </div>
    <div class="mt-5 flex gap-3">
        <button type="button" class="rounded-lg bg-[#123c80] px-5 py-2 font-bold text-white">Enregistrer</button>
        <a href="{{ url($backUrl) }}" class="rounded-lg border border-slate-300 px-5 py-2 text-slate-600">Annuler</a>
    </div>
</form>
