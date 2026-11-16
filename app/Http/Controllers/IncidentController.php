<?php

namespace App\Http\Controllers;

use App\Enums\EquipmentStatus;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use App\Http\Requests\FilterIncidentsRequest;
use App\Http\Requests\StoreIncidentRequest;
use App\Models\Equipment;
use App\Models\Incident;
use App\Models\Laboratory;
use App\Services\IncidentWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class IncidentController extends Controller
{
    public function index(FilterIncidentsRequest $request): View
    {
        $incidents = Incident::query()
            ->visibleTo($request->user())
            ->filter($request->filters())
            ->with(['equipment', 'laboratory', 'reporter'])
            ->latest('occurred_on')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('incidents.index', [
            'incidents' => $incidents,
            'filters' => $request->filters(),
            'laboratories' => Laboratory::query()->visibleTo($request->user())->orderBy('name')->get(),
            'statuses' => IncidentStatus::cases(),
            'types' => IncidentType::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Incident::class);

        return view('incidents.create', [
            'equipmentOptions' => Equipment::query()
                ->visibleTo($request->user())
                ->where('status', '!=', EquipmentStatus::Retired)
                ->with('laboratory')
                ->orderBy('name')
                ->get(),
            'selectedEquipmentId' => $request->integer('equipment') ?: null,
            'types' => IncidentType::cases(),
        ]);
    }

    public function store(StoreIncidentRequest $request, IncidentWorkflow $workflow): RedirectResponse
    {
        $incident = $workflow->report(
            $request->user(),
            $request->equipment(),
            $request->enum('type', IncidentType::class),
            $request->date('occurred_on'),
            $request->string('description')->toString(),
        );

        return redirect()
            ->route('incidents.show', $incident)
            ->with('status', 'Incident déclaré. Le matériel est maintenant marqué « '.$incident->type->equipmentStatus()->label().' ».');
    }

    public function show(Incident $incident): View
    {
        Gate::authorize('view', $incident);

        $incident->load(['equipment', 'laboratory.department', 'reporter', 'closer', 'updates.author']);

        return view('incidents.show', [
            'incident' => $incident,
            'outcomes' => EquipmentStatus::resolutionOutcomes(),
        ]);
    }
}
