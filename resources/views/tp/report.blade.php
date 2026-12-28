@extends('layouts.app')

@section('title', 'Rapport de séance')

@section('content')
<h1 class="text-2xl font-bold text-[#0e3b2e]">Rapport de séance</h1>
<p class="mb-4 text-slate-500">{{ $session->code }}, {{ $session->title }}, {{ $session->date->format('d/m/Y') }}</p>
<form method="POST" action="{{ route('tp-sessions.report.store', $session) }}" class="max-w-4xl rounded-xl border border-slate-200 bg-white p-5">
    @csrf
    <label class="block text-xs text-slate-500">Observations *
        <textarea name="content" rows="6" required maxlength="5000" class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900">{{ old('content') }}</textarea>
        @error('content')<span class="text-red-600">{{ $message }}</span>@enderror
    </label>
    <p class="mt-4 text-xs text-slate-500">Les matériels, consommables et incidents seront ajoutés quand ces modules seront disponibles.</p>
    <div class="mt-5 flex gap-3">
        <button type="submit" class="rounded-lg bg-[#12805c] px-5 py-2 font-bold text-white">Enregistrer le rapport</button>
        <a href="{{ route('tp-sessions.index') }}" class="rounded-lg border border-slate-300 px-5 py-2 text-slate-600">Annuler</a>
    </div>
</form>
@endsection
