<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateIncidentStatusRequest;
use App\Models\Incident;
use App\Services\IncidentWorkflow;
use Illuminate\Http\RedirectResponse;

class IncidentStatusController extends Controller
{
    public function update(UpdateIncidentStatusRequest $request, Incident $incident, IncidentWorkflow $workflow): RedirectResponse
    {
        $incident = $request->perform($workflow);

        return redirect()
            ->route('incidents.show', $incident)
            ->with('status', 'Statut mis à jour : '.$incident->status->label().'.');
    }
}
