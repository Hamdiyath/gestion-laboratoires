@php
    use App\Enums\IncidentStatus;
@endphp

<x-layouts.app :title="'Incident #'.$incident->id">
    <div class="mb-6">
        <a href="{{ route('incidents.index') }}" class="text-sm text-slate-500 hover:text-slate-900">&larr; Incidents</a>
        <div class="mt-1 flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-semibold tracking-tight">{{ $incident->type->label() }} · {{ $incident->equipment->name }}</h1>
            <x-incident-status :status="$incident->status" />
        </div>
        <p class="text-sm text-slate-500">
            Incident #{{ $incident->id }}, déclaré par {{ $incident->reporter->name }} le {{ $incident->created_at->format('d/m/Y à H:i') }}
        </p>
    </div>

    @error('status')
        <div role="alert" class="mb-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>
    @enderror

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="rounded-lg border border-slate-200 bg-white p-6">
                <h2 class="mb-4 text-sm font-semibold uppercase tracking-wide text-slate-500">Détails</h2>
                <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-slate-500">Matériel</dt>
                        <dd class="font-medium">{{ $incident->equipment->name }}</dd>
                        <dd class="text-slate-500">{{ $incident->equipment->inventory_code }} · {{ $incident->equipment->status->label() }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Laboratoire</dt>
                        <dd class="font-medium">{{ $incident->laboratory->name }}</dd>
                        <dd class="text-slate-500">{{ $incident->laboratory->department->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Constaté le</dt>
                        <dd class="font-medium">{{ $incident->occurred_on->format('d/m/Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Type</dt>
                        <dd class="font-medium">{{ $incident->type->label() }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-slate-500">Nature du problème</dt>
                        <dd class="whitespace-pre-line">{{ $incident->description }}</dd>
                    </div>
                </dl>
            </section>

            @if ($incident->resolved_at)
                <section class="rounded-lg border border-sky-200 bg-sky-50/50 p-6 text-sm">
                    <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-sky-700">Résolution</h2>
                    <p class="whitespace-pre-line">{{ $incident->resolution }}</p>
                    <p class="mt-3 text-slate-600">
                        Matériel {{ mb_strtolower($incident->equipment_outcome->label()) }}, le {{ $incident->resolved_at->format('d/m/Y') }}.
                        @if ($incident->closed_at)
                            Clôture validée par {{ $incident->closer->name }} le {{ $incident->closed_at->format('d/m/Y') }}.
                        @endif
                    </p>
                </section>
            @endif

            <section class="rounded-lg border border-slate-200 bg-white p-6">
                <h2 class="mb-4 text-sm font-semibold uppercase tracking-wide text-slate-500">Historique</h2>
                <ol class="space-y-4">
                    @foreach ($incident->updates as $update)
                        <li class="flex gap-3 text-sm">
                            <span @class([
                                'mt-1.5 size-2 shrink-0 rounded-full',
                                'bg-slate-900' => $update->isStatusChange(),
                                'bg-slate-300' => ! $update->isStatusChange(),
                            ])></span>
                            <div>
                                <p>
                                    <span class="font-medium">{{ $update->author->name }}</span>
                                    @if ($update->from_status === null && $update->to_status !== null)
                                        a déclaré l'incident
                                    @elseif ($update->isStatusChange())
                                        a fait passer l'incident de « {{ $update->from_status->label() }} » à « {{ $update->to_status->label() }} »
                                    @else
                                        a commenté
                                    @endif
                                    <span class="text-slate-400">· {{ $update->created_at->format('d/m/Y H:i') }}</span>
                                </p>
                                @if ($update->comment)
                                    <p class="mt-1 whitespace-pre-line text-slate-600">{{ $update->comment }}</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>

                @can('comment', $incident)
                    <form method="POST" action="{{ route('incidents.comments.store', $incident) }}" class="mt-6 border-t border-slate-100 pt-4">
                        @csrf
                        <label for="new-comment" class="mb-1 block text-sm font-medium">Ajouter un commentaire</label>
                        <textarea id="new-comment" name="comment" rows="2" maxlength="2000" required
                                  class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">{{ old('status') ? '' : old('comment') }}</textarea>
                        @if (! old('status'))
                            @error('comment')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        @endif
                        <div class="mt-2 flex justify-end">
                            <button type="submit" class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium hover:bg-slate-50">Commenter</button>
                        </div>
                    </form>
                @endcan
            </section>
        </div>

        <aside class="space-y-4">
            @php
                $canHandle = auth()->user()->can('handle', $incident);
                $canReview = auth()->user()->can('review', $incident);
            @endphp

            @if ($incident->status === IncidentStatus::Open && $canHandle)
                <form method="POST" action="{{ route('incidents.status.update', $incident) }}" class="rounded-lg border border-slate-200 bg-white p-4">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="{{ IncidentStatus::InProgress->value }}">
                    <h2 class="font-medium">Prendre en charge</h2>
                    <p class="mb-3 text-sm text-slate-500">Signale que l'incident est en cours de traitement.</p>
                    <button type="submit" class="w-full rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Passer « En cours »</button>
                </form>
            @endif

            @if ($incident->status->isActive() && $canHandle)
                <form method="POST" action="{{ route('incidents.status.update', $incident) }}" class="space-y-3 rounded-lg border border-slate-200 bg-white p-4">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="{{ IncidentStatus::Resolved->value }}">
                    <h2 class="font-medium">Marquer comme résolu</h2>
                    <div>
                        <label for="resolution" class="mb-1 block text-sm">Solution apportée</label>
                        <textarea id="resolution" name="resolution" rows="3" maxlength="2000" required
                                  placeholder="Réparation, remplacement, matériel retrouvé…"
                                  class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">{{ old('resolution') }}</textarea>
                        @error('resolution')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <fieldset>
                        <legend class="mb-1 text-sm">État final du matériel</legend>
                        <div class="space-y-1">
                            @foreach ($outcomes as $outcome)
                                <label class="flex items-center gap-2 text-sm">
                                    <input type="radio" name="equipment_outcome" value="{{ $outcome->value }}" required @checked(old('equipment_outcome') === $outcome->value)>
                                    {{ $outcome->label() }}
                                </label>
                            @endforeach
                        </div>
                        @error('equipment_outcome')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </fieldset>
                    <button type="submit" class="w-full rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Marquer comme résolu</button>
                </form>
            @endif

            @if ($incident->status === IncidentStatus::Resolved)
                @if ($canReview)
                    <div class="space-y-3 rounded-lg border border-slate-200 bg-white p-4">
                        <h2 class="font-medium">Validation de la clôture</h2>
                        <form method="POST" action="{{ route('incidents.status.update', $incident) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="{{ IncidentStatus::Closed->value }}">
                            <button type="submit" class="w-full rounded-md bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Valider la clôture</button>
                        </form>
                        <form method="POST" action="{{ route('incidents.status.update', $incident) }}" class="space-y-2 border-t border-slate-100 pt-3">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="{{ IncidentStatus::InProgress->value }}">
                            <label for="refusal" class="block text-sm">Ou refuser, en expliquant pourquoi</label>
                            <textarea id="refusal" name="comment" rows="2" maxlength="2000" required
                                      class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm">{{ old('status') ? old('comment') : '' }}</textarea>
                            @if (old('status'))
                                @error('comment')
                                    <p class="text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            @endif
                            <button type="submit" class="w-full rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-50">Refuser la clôture</button>
                        </form>
                    </div>
                @else
                    <p class="rounded-lg border border-slate-200 bg-white p-4 text-sm text-slate-600">
                        En attente de la validation du chef de département.
                    </p>
                @endif
            @endif

            @if ($incident->status === IncidentStatus::Closed)
                <p class="rounded-lg border border-slate-200 bg-white p-4 text-sm text-slate-600">Incident clôturé. Il reste consultable dans l'historique du matériel.</p>
            @endif
        </aside>
    </div>
</x-layouts.app>
