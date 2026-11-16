<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\IncidentResource;
use App\Models\Equipment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The incident history of one equipment, for its detail sheet (M3).
 */
class EquipmentIncidentController extends Controller
{
    public function index(Request $request, Equipment $equipment): AnonymousResourceCollection
    {
        abort_unless($request->user()->canAccess($equipment->laboratory), 404);

        return IncidentResource::collection(
            $equipment->incidents()->with('reporter')->latest('occurred_on')->latest('id')->get(),
        );
    }
}
