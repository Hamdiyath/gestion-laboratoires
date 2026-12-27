<?php

namespace App\Http\Controllers;

use App\Enums\EquipmentStatus;
use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use App\Enums\RoleName;
use App\Http\Requests\FilterIncidentsRequest;
use App\Http\Requests\StoreIncidentRequest;
use App\Models\Equipment;
use App\Models\Incident;
use App\Models\Laboratory;
use App\Services\Auth\AccessScope;
use App\Services\IncidentWorkflow;
use App\Services\Inventory\InventoryListing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class IncidentController extends Controller
{
    public function index(FilterIncidentsRequest $request): View
    {
        Gate::authorize('viewAny', Incident::class);

        $filters = $request->filters();
        $incidents = Incident::query()
            ->visibleTo($request->user())
            ->filter($filters)
            ->with(['equipment', 'laboratory', 'reporter'])
            ->latest('occurred_on')
            ->latest('id')
            ->paginate(InventoryListing::perPage($request->input('per_page')))
            ->withQueryString();

        return view('incidents.index', [
            'incidents' => $incidents,
            'filters' => $filters,
            'laboratories' => Laboratory::query()->visibleTo($request->user())->orderBy('name')->get(),
            'statuses' => IncidentStatus::cases(),
            'types' => IncidentType::cases(),
            'severities' => IncidentSeverity::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Incident::class);

        $user = $request->user();
        $canBrowseInventory = $user->hasRole(RoleName::DepartmentHead)
            || $user->hasRole(RoleName::LaboratoryHead);

        return view('incidents.create', [
            'equipmentOptions' => $canBrowseInventory
                ? Equipment::query()
                    ->whereIn('laboratory_id', app(AccessScope::class)->laboratoryIds($user))
                    ->where('status', '!=', EquipmentStatus::Retired->value)
                    ->whereNotIn('id', Incident::query()->unresolved()->select('equipment_id'))
                    ->with('laboratory')
                    ->orderBy('name')
                    ->get()
                : collect(),
            'canBrowseInventory' => $canBrowseInventory,
            'selectedEquipmentId' => $request->integer('equipment') ?: null,
            'types' => IncidentType::cases(),
            'severities' => IncidentSeverity::cases(),
        ]);
    }

    public function store(StoreIncidentRequest $request, IncidentWorkflow $workflow): RedirectResponse
    {
        $equipment = $request->equipment();
        $existing = Incident::query()->where('equipment_id', $equipment->id)->unresolved()->first();

        if ($existing !== null) {
            if ($request->user()->can('view', $existing)) {
                return redirect()->route('incidents.show', $existing)
                    ->withInput()
                    ->withErrors(['equipment_id' => "Ce matériel a déjà un incident non résolu ({$existing->code}). Ajoutez votre constat en commentaire."]);
            }

            return back()->withInput()->withErrors([
                'equipment_id' => 'Un incident non résolu existe déjà pour ce matériel.',
            ]);
        }

        $incident = $workflow->report(
            $request->user(),
            $equipment,
            $request->enum('type', IncidentType::class),
            $request->date('occurred_on'),
            $request->string('description')->toString(),
            $request->enum('severity', IncidentSeverity::class) ?? IncidentSeverity::Medium,
            $request->file('pictures') ?? [],
        );
        $equipmentStatus = $incident->type->equipmentStatus();

        return redirect()->route('incidents.show', $incident)
            ->with('status', $equipmentStatus === null
                ? 'Incident déclaré. Aucun changement d’état du matériel n’est nécessaire.'
                : 'Incident déclaré. Le matériel est maintenant marqué « '.$equipmentStatus->label().' ».');
    }

    public function show(Incident $incident): View
    {
        Gate::authorize('view', $incident);
        $incident->load(['equipment', 'laboratory.department', 'reporter', 'resolver', 'updates.author', 'attachments']);

        return view('incidents.show', [
            'incident' => $incident,
            'outcomes' => EquipmentStatus::resolutionOutcomes(),
        ]);
    }
}
