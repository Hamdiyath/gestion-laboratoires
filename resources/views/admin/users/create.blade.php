@extends('layouts.app')

@section('title', isset($values) ? 'Modifier l’utilisateur' : 'Nouvel utilisateur')

@section('content')
@php
    use App\Enums\RoleName;

    $groups = [
        'laboratory_ids' => ['Laboratoires', $laboratories],
        'filiere_ids' => ['Filières', $filieres],
        'classe_ids' => ['Classes', $classes],
    ];
    $meta = [
        'Chef de département' => ['department_id', 'M3 21V7l9-4 9 4v14M9 21v-6h6v6'],
        'Chef de laboratoire' => ['department_id laboratory_ids', 'M9 3h6M10 3v6l-5 9a2 2 0 002 3h10a2 2 0 002-3l-5-9V3M8 15h8'],
        'Professeur' => ['department_id classe_ids', 'M2 9l10-5 10 5-10 5-10-5zM6 11v5c3 3 9 3 12 0v-5'],
        'Responsable de filière ou de classe' => ['department_id filiere_ids classe_ids', 'M17 20v-2a5 5 0 00-10 0v2M12 11a4 4 0 100-8 4 4 0 000 8z'],
        'Administrateur technique' => ['', 'M12 3l8 3v6c0 5-4 8-8 9-4-1-8-4-8-9V6l8-3zM9 12l2 2 4-4'],
    ];
    $field = 'mt-1 block w-full rounded-xl border border-slate-200 bg-[#f4f7f5] px-4 py-3 text-sm text-slate-900 transition focus:border-[#12805c] focus:bg-white focus:outline-none focus:ring-4 focus:ring-emerald-100';
    $chip = 'cursor-pointer rounded-full border border-slate-300 px-4 py-2 text-slate-600 transition has-[:checked]:border-[#12805c] has-[:checked]:bg-[#12805c] has-[:checked]:text-white has-[:focus-visible]:ring-4 has-[:focus-visible]:ring-emerald-200';
    $card = 'rounded-2xl border border-slate-200 bg-white p-6 shadow-sm';
@endphp

@include('admin.partials.tabs')

<div class="relative mb-6 overflow-hidden rounded-2xl bg-[#0e3b2e] p-6 text-white md:p-8">
    <div class="absolute -right-10 -top-16 size-56 rounded-full border-[28px] border-amber-300/25"></div>
    <h1 class="text-2xl font-bold md:text-3xl">{{ isset($values) ? 'Modifier l’utilisateur' : 'Nouvel utilisateur' }}</h1>
    <p class="mt-1 text-emerald-100">Remplissez la fiche, le badge se compose en direct.</p>
    <div class="mt-5 h-2 max-w-md rounded-full bg-white/15"><div id="bar" class="h-2 w-0 rounded-full bg-amber-400 transition-all duration-500"></div></div>
    <p id="progress" class="mt-2 text-xs text-emerald-200" aria-live="polite"></p>
</div>

<form id="user-form" method="POST" action="{{ $action }}" class="grid items-start gap-6 lg:grid-cols-[1fr_20rem]">
    @csrf
    @if($method === 'PUT') @method('PUT') @endif
    <div class="space-y-6">
        <section class="{{ $card }}">
            <h2 class="mb-4 text-lg font-bold text-[#0e3b2e]">Qui est-ce ?</h2>
            <div class="grid gap-4 md:grid-cols-2">
                @foreach([['name', 'Nom *', 'text', true], ['first_name', 'Prénom *', 'text', true], ['email', 'Adresse e-mail *', 'email', true], ['phone', 'Téléphone', 'tel', false]] as [$key, $label, $type, $required])
                    <label class="text-xs font-semibold text-slate-500">{{ $label }}
                        <input type="{{ $type }}" name="{{ $key }}" value="{{ old($key, $values[$key] ?? '') }}" @required($required) class="{{ $field }}">
                        @error($key)<span class="font-normal text-red-600">{{ $message }}</span>@enderror
                    </label>
                @endforeach
            </div>
        </section>

        <fieldset class="{{ $card }}">
            <h2 class="mb-4 text-lg font-bold text-[#0e3b2e]">Quel est son rôle ? *</h2>
            @error('roles')<p class="mb-3 text-xs text-red-600">{{ $message }}</p>@enderror
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach(RoleName::cases() as $role)
                    @php([$needs, $icon] = $meta[$role->label()] ?? ['', 'M5 12h14'])
                    <label class="group relative cursor-pointer rounded-2xl border-2 border-slate-200 p-4 transition hover:-translate-y-0.5 hover:border-emerald-300 has-[:checked]:border-[#12805c] has-[:checked]:bg-emerald-50 has-[:focus-visible]:ring-4 has-[:focus-visible]:ring-emerald-200">
                        <input type="checkbox" name="roles[]" value="{{ $role->value }}" data-label="{{ $role->label() }}" data-needs="{{ $needs }}" @checked(in_array($role->value, old('roles', $values['roles'] ?? []))) class="absolute right-3 top-3 size-4 accent-[#12805c]">
                        <span class="flex size-11 items-center justify-center rounded-xl bg-amber-100 text-amber-700 transition group-has-[:checked]:bg-[#12805c] group-has-[:checked]:text-white">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="size-6" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                        </span>
                        <span class="mt-3 block font-semibold text-slate-800">{{ $role->label() }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <section id="assignments" class="{{ $card }} space-y-5">
            <h2 class="text-lg font-bold text-[#0e3b2e]">Où intervient cette personne ?</h2>
            <label data-field="department_id" class="block text-xs font-semibold text-slate-500">Département
                <select name="department_id" class="{{ $field }}">
                    <option value="">Choisir</option>
                    @foreach($departments as $id => $label)
                        <option value="{{ $id }}" @selected(old('department_id', $values['department_id'] ?? '') == $id)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('department_id')<span class="font-normal text-red-600">{{ $message }}</span>@enderror
            </label>
            @foreach($groups as $key => [$label, $options])
                <fieldset data-field="{{ $key }}">
                    <legend class="mb-2 text-xs font-semibold text-slate-500">{{ $label }}</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach($options as $id => $text)
                            <label class="{{ $chip }}">
                                <input type="checkbox" name="{{ $key }}[]" value="{{ $id }}" @checked(in_array($id, (array) old($key, $values[$key] ?? []))) class="sr-only">
                                {{ $text }}
                            </label>
                        @endforeach
                    </div>
                    @error($key)<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </fieldset>
            @endforeach
        </section>
    </div>

    <aside class="lg:sticky lg:top-6">
        <div class="overflow-hidden rounded-3xl bg-white shadow-xl ring-1 ring-slate-200">
            <div class="bg-gradient-to-br from-[#0e3b2e] to-[#12805c] px-6 pb-12 pt-4 text-center text-white">
                <div class="mx-auto h-2 w-14 rounded-full bg-amber-400"></div>
                <p class="mt-4 font-semibold">INSTI-Lokossa</p>
            </div>
            <div class="-mt-9 px-6 pb-6 text-center">
                <div id="initials" class="mx-auto flex size-20 items-center justify-center rounded-full border-4 border-amber-300 bg-amber-50 text-2xl font-bold text-[#0e3b2e]">?</div>
                <p id="fullname" class="mt-3 break-words text-lg font-bold text-slate-900"></p>
                <p id="mail" class="break-all text-xs text-slate-500"></p>
                <div id="badges" class="mt-4 flex flex-wrap justify-center gap-2"></div>
                <p id="places" class="mt-4 border-t border-dashed border-slate-200 pt-4 text-xs text-slate-500"></p>
            </div>
        </div>
        <button type="submit" class="mt-4 w-full rounded-xl bg-[#12805c] py-3 font-bold text-white shadow-lg shadow-emerald-900/20 transition hover:bg-[#0e3b2e]">{{ isset($values) ? 'Enregistrer' : 'Créer le compte' }}</button>
        <a href="{{ url('/admin/users') }}" class="mt-2 block py-2 text-center text-slate-500">Annuler</a>
        @unless(isset($values))
            <p class="text-center text-xs text-slate-500">La personne recevra un e-mail d’invitation pour choisir son mot de passe.</p>
        @endunless
    </aside>
</form>

<script>
    (() => {
        const form = document.getElementById('user-form');
        const el = id => document.getElementById(id);
        const val = name => form.elements[name].value.trim();
        const update = () => {
            const roles = [...form.querySelectorAll('[data-needs]:checked')];
            const needed = roles.flatMap(role => role.dataset.needs.split(' ').filter(Boolean));
            const places = [];
            form.querySelectorAll('[data-field]').forEach(block => {
                const show = needed.includes(block.dataset.field);
                block.classList.toggle('hidden', !show);
                block.querySelectorAll('input, select').forEach(input => {
                    input.disabled = !show;
                    if (show && (input.checked || (input.tagName === 'SELECT' && input.value))) places.push(input.tagName === 'SELECT' ? input.selectedOptions[0].text : input.parentElement.textContent.trim());
                });
            });
            el('assignments').classList.toggle('hidden', needed.length === 0);
            el('initials').textContent = (val('first_name').charAt(0) + val('name').charAt(0)).toUpperCase() || '?';
            el('fullname').textContent = (val('first_name') + ' ' + val('name')).trim() || 'Nouveau membre';
            el('mail').textContent = val('email') || 'adresse e-mail';
            el('badges').replaceChildren(...roles.map(role => {
                const badge = document.createElement('span');
                badge.className = 'rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800';
                badge.textContent = role.dataset.label;
                return badge;
            }));
            el('places').textContent = places.join(', ') || 'Aucune affectation';
            const done = [val('name'), val('first_name'), val('email') && form.elements.email.validity.valid, roles.length].filter(Boolean).length;
            el('bar').style.width = (done * 25) + '%';
            el('progress').textContent = done === 4 ? 'Fiche complète' : done + ' élément(s) obligatoire(s) sur 4';
        };
        form.addEventListener('input', update);
        form.addEventListener('change', update);
        update();
    })();
</script>
@endsection
