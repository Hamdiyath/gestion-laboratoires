<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreIncidentCommentRequest;
use App\Models\Incident;
use App\Services\IncidentWorkflow;
use Illuminate\Http\RedirectResponse;

class IncidentCommentController extends Controller
{
    public function store(StoreIncidentCommentRequest $request, Incident $incident, IncidentWorkflow $workflow): RedirectResponse
    {
        $workflow->comment($incident, $request->user(), $request->string('comment')->toString(), $request->boolean('is_action'));

        return redirect()
            ->route('incidents.show', $incident)
            ->with('status', 'Commentaire ajouté.');
    }
}
