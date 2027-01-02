@extends('layouts.app')

@section('title', 'Importer la liste officielle')

@section('content')
@include('admin.partials.tabs')
<h1 class="mb-4 text-2xl font-bold text-[#0e1f3b]">Importer la liste officielle</h1>

@if(session('status'))
    <p role="status" class="mb-4 max-w-3xl rounded-lg bg-blue-50 px-4 py-3 text-[#123c80]">{{ session('status') }}</p>
@endif

@if($errors->get('file'))
    <ul role="alert" class="mb-4 max-w-3xl rounded-lg bg-red-100 px-4 py-3 text-red-700">
        @foreach($errors->get('file') as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
@endif

<form method="POST" action="{{ route('admin.registry.store') }}" enctype="multipart/form-data" class="max-w-3xl rounded-xl border border-slate-200 bg-white p-5">
    @csrf
    <p class="text-slate-500">Fichier .xlsx de 2 Mo au plus. Colonnes de la première ligne :</p>
    <p class="mt-2 font-bold text-[#0e1f3b]">{{ implode(' · ', $columns) }}</p>
    <label for="file" class="mt-4 block text-xs text-slate-500">Fichier</label>
    <input id="file" type="file" name="file" accept=".xlsx" required class="mt-1 block w-full rounded-lg border border-slate-200 px-3 py-2">
    <button type="submit" class="mt-5 rounded-lg bg-[#123c80] px-5 py-2 font-bold text-white">Importer</button>
</form>
@endsection
