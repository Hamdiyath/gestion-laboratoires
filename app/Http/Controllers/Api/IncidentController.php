<?php

namespace App\Http\Controllers\Api;

use App\Enums\IncidentType;
use App\Http\Controllers\Controller;
use App\Http\Requests\FilterIncidentsRequest;
use App\Http\Requests\StoreIncidentRequest;
use App\Http\Resources\IncidentResource;
use App\Models\Incident;
use App\Services\IncidentWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class IncidentController extends Controller
{
    public function index(FilterIncidentsRequest $request): AnonymousResourceCollection
    {
        $incidents = Incident::query()
            ->visibleTo($request->user())
            ->filter($request->filters())
            ->with(['equipment', 'laboratory', 'reporter'])
            ->latest('occurred_on')
            ->latest('id')
            ->paginate(15);

        return IncidentResource::collection($incidents);
    }

    public function store(StoreIncidentRequest $request, IncidentWorkflow $workflow): JsonResponse
    {
        $incident = $workflow->report(
            $request->user(),
            $request->equipment(),
            $request->enum('type', IncidentType::class),
            $request->date('occurred_on'),
            $request->string('description')->toString(),
        );

        return IncidentResource::make($incident->load(['equipment', 'laboratory', 'reporter', 'updates.author']))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Incident $incident): IncidentResource
    {
        Gate::authorize('view', $incident);

        return IncidentResource::make($incident->load(['equipment', 'laboratory', 'reporter', 'closer', 'updates.author']));
    }
}
