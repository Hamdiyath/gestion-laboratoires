@extends('registration.layout')

@section('content')
<form method="POST" action="{{ route('registration.store') }}" class="mt-8">
    @csrf
    @foreach([
        ['email', 'Adresse e-mail', 'email', $email],
        ['code', 'Code à 6 chiffres', 'text', old('code')],
        ['password', 'Mot de passe (8 caractères au moins)', 'password', ''],
        ['password_confirmation', 'Confirmer le mot de passe', 'password', ''],
    ] as [$name, $label, $type, $value])
        <label for="{{ $name }}" class="mt-4 block font-semibold text-slate-700">{{ $label }}</label>
        <input id="{{ $name }}" type="{{ $type }}" name="{{ $name }}" value="{{ $value }}" required @if($name === 'code') inputmode="numeric" maxlength="6" @endif class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3">
        @error($name)<p class="mt-1 text-red-600">{{ $message }}</p>@enderror
    @endforeach
    <button type="submit" class="mt-6 w-full cursor-pointer rounded-xl bg-[#123c80] py-3.5 text-base font-bold text-white">Créer mon compte</button>
</form>
<p class="mt-4 text-center"><a href="{{ route('registration.create') }}" class="text-[#123c80] hover:underline">Demander un nouveau code</a></p>
@endsection
