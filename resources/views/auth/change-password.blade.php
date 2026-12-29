@extends('layouts.app')

@section('title', 'Mon mot de passe')

@section('content')
@php($field = 'mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900')
<div class="mx-auto max-w-lg">
    <h1 class="mb-4 text-2xl font-bold text-[#0e3b2e]">Changer mon mot de passe</h1>

    @if($forced)
        <p role="alert" class="mb-4 rounded-lg bg-amber-100 px-4 py-3 text-amber-800">Vous devez choisir un nouveau mot de passe avant de continuer.</p>
    @endif
    @if(session('status'))
        <p role="status" class="mb-4 rounded-lg bg-emerald-100 px-4 py-3 text-emerald-800">{{ session('status') }}</p>
    @endif
    @if(session('warning'))
        <p role="alert" class="mb-4 rounded-lg bg-amber-100 px-4 py-3 text-amber-800">{{ session('warning') }}</p>
    @endif

    <form method="POST" action="{{ route('account.password.update') }}" class="rounded-xl border border-slate-200 bg-white p-6">
        @csrf
        @method('PUT')
        <label class="block text-xs text-slate-500">Mot de passe actuel
            <input type="password" name="current_password" autocomplete="current-password" required class="{{ $field }}">
        </label>
        @error('current_password')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror

        <label class="mt-4 block text-xs text-slate-500">Nouveau mot de passe (8 caractères minimum)
            <input type="password" name="password" autocomplete="new-password" required minlength="8" class="{{ $field }}">
        </label>
        @error('password')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror

        <label class="mt-4 block text-xs text-slate-500">Confirmation
            <input type="password" name="password_confirmation" autocomplete="new-password" required minlength="8" class="{{ $field }}">
        </label>

        <div class="mt-5 flex gap-3">
            <button type="submit" class="rounded-lg bg-[#12805c] px-5 py-2 font-bold text-white">Enregistrer</button>
            @unless($forced)
                <a href="{{ url('/dashboard') }}" class="rounded-lg border border-slate-300 px-5 py-2 text-slate-600">Annuler</a>
            @endunless
        </div>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">
        @csrf
        <button type="submit" class="text-slate-500 underline">Se déconnecter</button>
    </form>
</div>
@endsection
