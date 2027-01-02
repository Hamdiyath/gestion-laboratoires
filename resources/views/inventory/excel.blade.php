@extends('layouts.app')

@section('title', 'Import / Export Excel')

@section('content')
@php($field = 'mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm')
<div class="mb-4"><h1 class="text-2xl font-bold text-[#0e3b2e]">Import / Export Excel</h1><p class="mt-1 text-slate-500">Téléchargez un modèle, importez votre inventaire ou exportez les données autorisées.</p></div>
@if($errors->any())<div class="mb-4 rounded-lg bg-red-50 p-3 text-red-800">@foreach($errors->all() as $message)<p>{{ $message }}</p>@endforeach</div>@endif
@if(session('importResult'))
    @php($result = session('importResult'))
    <section class="mb-5 rounded-xl border border-slate-200 bg-white p-4" role="status">
        <h2 class="text-lg font-bold text-[#0e3b2e]">Résultat de l’import — {{ $labels[$result['type']] }}</h2>
        <p class="mt-2">{{ $result['imported'] }} ligne(s) importée(s), {{ count($result['errors']) }} erreur(s).</p>
        @if($result['errors'])
            <div class="mt-3 overflow-x-auto"><table class="w-full text-left"><thead class="bg-[#f4f7f5] text-xs text-slate-500"><tr><th class="px-3 py-2">Ligne</th><th class="px-3 py-2">Erreurs</th></tr></thead><tbody>
                @foreach($result['errors'] as $error)<tr class="border-b border-slate-100"><td class="px-3 py-2">{{ $error['line'] }}</td><td class="px-3 py-2">{{ implode(' ', $error['messages']) }}</td></tr>@endforeach
            </tbody></table></div>
        @endif
    </section>
@endif
<form method="GET" action="{{ route('inventory.excel.index') }}" class="mb-5 flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4">
    <label class="grid gap-1 text-xs text-slate-600">Laboratoire pour l’export<select name="laboratory_id" class="{{ $field }}"><option value="">Tous mes laboratoires</option>@foreach($laboratories as $laboratory)<option value="{{ $laboratory->id }}" @selected(request('laboratory_id') == $laboratory->id)>{{ $laboratory->name }}</option>@endforeach</select></label>
    <button class="rounded-lg border border-[#12805c] px-5 py-2 font-semibold text-[#12805c]">Appliquer</button>
</form>
<div class="grid gap-4 lg:grid-cols-2">
    @foreach($datasets as $type => $headings)
        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-lg font-bold text-[#0e3b2e]">{{ $labels[$type] }}</h2>
            <p class="mt-1 text-sm text-slate-500">Modèle XLSX : {{ implode(', ', $headings) }}</p>
            @if ($canExport ?? false)
                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="{{ route('inventory.excel.template', $type) }}" class="rounded-lg border border-[#12805c] px-4 py-2 text-sm font-semibold text-[#12805c]">Télécharger le modèle</a>
                    <a href="{{ route('inventory.excel.export', ['type' => $type, 'laboratory_id' => request('laboratory_id')]) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Exporter {{ $labels[$type] }}</a>
                </div>
            @endif
            @if ($canWrite ?? false)
                <form method="POST" action="{{ route('inventory.excel.import', $type) }}" enctype="multipart/form-data" class="mt-5 border-t border-slate-100 pt-4">
                    @csrf
                    <label class="grid gap-1 text-xs text-slate-600">Importer un fichier XLSX, XLS ou CSV<input type="file" name="file" required accept=".xlsx,.xls,.csv,.txt" class="{{ $field }}"></label>
                    <p class="mt-1 text-xs text-slate-500">Import immédiat ; le récapitulatif affichera les lignes acceptées et les erreurs.</p>
                    <button class="mt-3 rounded-lg bg-[#12805c] px-4 py-2 text-sm font-bold text-white">Importer {{ $labels[$type] }}</button>
                </form>
            @endif
        </section>
    @endforeach
</div>
@endsection
