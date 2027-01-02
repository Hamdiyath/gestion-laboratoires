@extends('layouts.app')

@section('title', $incident->code)

@section('content')
@php($field = 'mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm')
<div class="mb-4"><a href="{{ route('incidents.index') }}" class="text-sm font-semibold text-[#12805c]">← Incidents</a></div>
@if(session('status'))<div class="mb-4 rounded-lg bg-emerald-50 p-3 text-emerald-800" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="mb-4 rounded-lg bg-red-50 p-3 text-red-800">@foreach($errors->all() as $message)<p>{{ $message }}</p>@endforeach</div>@endif
<div class="mb-5 flex flex-wrap items-start justify-between gap-3">
    <div><p class="font-mono text-sm text-slate-500">{{ $incident->code }}</p><h1 class="mt-1 text-2xl font-bold text-[#0e3b2e]">{{ $incident->type->label() }} — {{ $incident->equipment->name }}</h1><p class="mt-1 text-slate-600">{{ $incident->equipment->inventory_code }} · {{ $incident->laboratory->name }}</p></div>
    <x-incident-status :status="$incident->status" />
</div>
<div class="grid gap-4 lg:grid-cols-3">
    <section class="space-y-4 lg:col-span-2">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-lg font-bold text-[#0e3b2e]">Déclaration</h2>
            <dl class="mt-3 grid gap-3 sm:grid-cols-2"><div><dt class="text-xs text-slate-500">Déclaré par</dt><dd>{{ trim($incident->reporter->first_name.' '.$incident->reporter->name) }}</dd></div><div><dt class="text-xs text-slate-500">Date du constat</dt><dd>{{ $incident->occurred_on->format('d/m/Y') }}</dd></div><div><dt class="text-xs text-slate-500">Gravité</dt><dd>{{ $incident->severity->label() }}</dd></div><div><dt class="text-xs text-slate-500">État du matériel</dt><dd>{{ ['in_service' => 'En service', 'broken' => 'En panne', 'lost' => 'Perdu ou volé', 'retired' => 'Réformé'][$incident->equipment->status] ?? $incident->equipment->status }}</dd></div></dl>
            <p class="mt-4 whitespace-pre-line">{{ $incident->description }}</p>
            @if($incident->attachments->isNotEmpty())<div class="mt-4"><h3 class="font-semibold">Photos jointes</h3><ul class="mt-2 list-inside list-disc">@foreach($incident->attachments as $attachment)<li><a class="text-[#12805c] underline" href="{{ route('incidents.attachments.show', [$incident, $attachment]) }}">{{ $attachment->original_name }}</a></li>@endforeach</ul></div>@endif
            @if($incident->resolution)<div class="mt-4 rounded-lg bg-emerald-50 p-3"><h3 class="font-semibold text-emerald-900">Résolution</h3><p class="mt-1 whitespace-pre-line">{{ $incident->resolution }}</p><p class="mt-2 text-xs text-emerald-800">{{ $incident->resolved_at?->format('d/m/Y H:i') }}@if($incident->resolver) · {{ trim($incident->resolver->first_name.' '.$incident->resolver->name) }}@endif · {{ $incident->equipment_outcome?->label() }}</p></div>@endif
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-lg font-bold text-[#0e3b2e]">Historique</h2>
            <ol class="mt-3 space-y-4 border-l-2 border-slate-200 pl-4">
                @foreach($incident->updates as $update)
                    <li><p class="font-medium">@if($update->to_status){{ $update->to_status->label() }}@elseif($update->update_type === 'action')Action enregistrée @else Commentaire @endif</p><p class="text-xs text-slate-500">{{ $update->created_at?->format('d/m/Y H:i') }} · {{ $update->author ? trim($update->author->first_name.' '.$update->author->name) : 'Compte supprimé' }}</p>@if($update->comment)<p class="mt-1 whitespace-pre-line">{{ $update->comment }}</p>@endif</li>
                @endforeach
            </ol>
            @can('comment', $incident)
            <form method="POST" action="{{ route('incidents.comments.store', $incident) }}" class="mt-5 border-t border-slate-100 pt-4">@csrf<label class="text-xs text-slate-600">Ajouter un commentaire<textarea name="comment" required maxlength="2000" rows="3" class="{{ $field }}"></textarea></label><label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="is_action" value="1"> Marquer comme action intermédiaire</label><button class="mt-3 rounded-lg border border-[#12805c] px-4 py-2 font-semibold text-[#12805c]">Ajouter</button></form>
            @endcan
        </div>
    </section>
    <aside class="space-y-4">
        @can('handle', $incident)
            @if($incident->isUnresolved())
                <form method="POST" action="{{ route('incidents.status.update', $incident) }}" class="rounded-xl border border-slate-200 bg-white p-5">@csrf @method('PATCH')<h2 class="text-lg font-bold text-[#0e3b2e]">Résoudre l’incident</h2><input type="hidden" name="status" value="resolved"><label class="mt-3 block text-xs text-slate-600">Solution apportée *<textarea name="resolution" required maxlength="2000" rows="3" class="{{ $field }}"></textarea></label><label class="mt-3 block text-xs text-slate-600">État final du matériel *<select name="equipment_outcome" required class="{{ $field }}">@foreach($outcomes as $outcome)<option value="{{ $outcome->value }}">{{ $outcome->label() }}</option>@endforeach</select></label><button class="mt-4 rounded-lg bg-[#12805c] px-4 py-2 font-bold text-white">Marquer comme résolu</button></form>
            @else
                <form method="POST" action="{{ route('incidents.status.update', $incident) }}" class="rounded-xl border border-slate-200 bg-white p-5">@csrf @method('PATCH')<h2 class="text-lg font-bold text-[#0e3b2e]">Rouvrir l’incident</h2><input type="hidden" name="status" value="unresolved"><label class="mt-3 block text-xs text-slate-600">Motif de la réouverture *<textarea name="comment" required maxlength="2000" rows="3" class="{{ $field }}"></textarea></label><button class="mt-4 rounded-lg border border-amber-600 px-4 py-2 font-bold text-amber-800">Rouvrir l’incident</button></form>
            @endif
        @endcan
    </aside>
</div>
@endsection
