@extends('layouts.app')

@section('title', 'Nouvel utilisateur')

@section('content')
@php
    use App\Enums\RoleName;

    // Listes d'exemple : à remplacer par celles envoyées par le contrôleur
    $selects = [
        'department_id' => ['Département', false, ['Génie Électrique']],
        'laboratory_ids[]' => ['Laboratoires affectés', true, ['Labo Élec 1', 'Labo Réseau']],
        'filiere_ids[]' => ['Filières affectées', true, ['GEI-IT', 'GEI-EE']],
        'classe_ids[]' => ['Classes affectées', true, ['GEI-IT 3', 'GEI-EE 3']],
    ];
    $field = 'mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900';
@endphp

<h1 class="mb-4 text-2xl font-bold text-[#0e3b2e]">{{ isset($values) ? 'Modifier l’utilisateur' : 'Nouvel utilisateur' }}</h1>

{{-- À relier : method="POST", action, @csrf, type="submit", old() et messages @error --}}
<form class="max-w-4xl rounded-xl border border-slate-200 bg-white p-6">
    <p class="mb-4 text-xs text-slate-500">Les champs marqués * sont obligatoires.</p>

    <div class="grid gap-4 md:grid-cols-2">
        @foreach([['name', 'Nom *', 'text', true], ['first_name', 'Prénom *', 'text', true], ['email', 'Adresse e-mail *', 'email', true], ['phone', 'Téléphone', 'tel', false]] as [$key, $label, $type, $required])
            <label class="text-xs text-slate-500">{{ $label }}
                <input type="{{ $type }}" name="{{ $key }}" value="{{ $values[$key] ?? '' }}" @required($required) class="{{ $field }}">
            </label>
        @endforeach
    </div>

    <fieldset class="mt-5">
        <legend class="text-xs text-slate-500">Rôles * (un ou plusieurs)</legend>
        <div class="mt-2 flex flex-wrap gap-4">
            @foreach(RoleName::cases() as $role)
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="roles[]" value="{{ $role->value }}" @checked(in_array($role->value, $values['roles'] ?? []))> {{ $role->label() }}
                </label>
            @endforeach
        </div>
    </fieldset>

    <div class="mt-5 grid gap-4 md:grid-cols-2">
        @foreach($selects as $key => [$label, $multiple, $options])
            <label class="text-xs text-slate-500">{{ $label }}
                <select name="{{ $key }}" @if($multiple) multiple @endif class="{{ $field }}">
                    @unless($multiple)<option value="">Choisir</option>@endunless
                    @foreach($options as $option)
                        <option @selected(in_array($option, (array) ($values[rtrim($key, '[]')] ?? [])))>{{ $option }}</option>
                    @endforeach
                </select>
            </label>
        @endforeach
    </div>

    @unless(isset($values))
    <p class="mt-4 text-xs text-slate-500">Un mot de passe temporaire sera généré. Il devra être changé à la première connexion.</p>
    @endunless

    <div class="mt-5 flex gap-3">
        <button type="button" class="rounded-lg bg-[#12805c] px-5 py-2 font-bold text-white">{{ isset($values) ? 'Enregistrer' : 'Créer le compte' }}</button>
        <a href="{{ url('/admin/users') }}" class="rounded-lg border border-slate-300 px-5 py-2 text-slate-600">Annuler</a>
    </div>
</form>
@endsection
