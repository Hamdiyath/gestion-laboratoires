<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateIncidentStatusRequest;
use App\Http\Resources\IncidentResource;
use App\Models\Incident;
use App\Services\IncidentWorkflow;

class IncidentStatusController extends Controller
{
    public function update(UpdateIncidentStatusRequest $request, Incident $incident, IncidentWorkflow $workflow): IncidentResource
    {
        $incident = $request->perform($workflow);

        return IncidentResource::make($incident->load(['equipment', 'laboratory', 'reporter', 'resolver', 'updates.author']));
    }
}
