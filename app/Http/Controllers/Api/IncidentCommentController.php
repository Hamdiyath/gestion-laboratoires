<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreIncidentCommentRequest;
use App\Http\Resources\IncidentUpdateResource;
use App\Models\Incident;
use App\Services\IncidentWorkflow;
use Illuminate\Http\JsonResponse;

class IncidentCommentController extends Controller
{
    public function store(StoreIncidentCommentRequest $request, Incident $incident, IncidentWorkflow $workflow): JsonResponse
    {
        $comment = $workflow->comment($incident, $request->user(), $request->string('comment')->toString(), $request->boolean('is_action'));

        return IncidentUpdateResource::make($comment->load('author'))->response()->setStatusCode(201);
    }
}
