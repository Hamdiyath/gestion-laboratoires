<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\IncidentResource;
use App\Models\Equipment;
use App\Models\Incident;
use App\Services\Auth\AccessScope;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * The incident history of one equipment, for its detail sheet (M3).
 */
class EquipmentIncidentController extends Controller
{
    public function index(Request $request, Equipment $equipment): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Incident::class);

        $user = $request->user();
        $inScope = in_array($equipment->laboratory_id, app(AccessScope::class)->laboratoryIds($user), true)
            || Incident::query()->visibleTo($user)->where('equipment_id', $equipment->id)->exists();
        abort_unless($inScope, 404);

        return IncidentResource::collection(
            Incident::query()->visibleTo($request->user())
                ->where('equipment_id', $equipment->id)
                ->with('reporter')
                ->latest('occurred_on')
                ->latest('id')
                ->get(),
        );
    }
}
