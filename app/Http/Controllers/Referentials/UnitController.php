<?php

namespace App\Http\Controllers\Referentials;

use App\Http\Controllers\Controller;
use App\Models\Unit;
use App\Services\Audit\ActionLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Unités de mesure des consommables. */
class UnitController extends Controller
{
    public function __construct(private ActionLogger $logger) {}

    /** Liste ouverte à tout compte connecté : l'inventaire en a besoin. */
    public function index(): JsonResponse
    {
        return response()->json(Unit::orderBy('name')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);

        $unit = DB::transaction(function () use ($data) {
            $unit = Unit::create($data + ['is_active' => true]);
            $this->log('unit.created', $unit);

            return $unit;
        });

        return response()->json($unit, 201);
    }

    public function update(Request $request, Unit $unit): JsonResponse
    {
        $data = $this->validated($request, $unit);
        $this->save($unit, $data, 'unit.updated');

        return response()->json($unit);
    }

    /** Une unité est désactivée, jamais supprimée. */
    public function status(Request $request, Unit $unit): JsonResponse
    {
        $request->validate(['is_active' => ['required', 'boolean']]);
        $active = $request->boolean('is_active');
        $this->save($unit, ['is_active' => $active], $active ? 'unit.activated' : 'unit.deactivated');

        return response()->json($unit);
    }

    private function validated(Request $request, ?Unit $unit = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('units', 'name')->ignore($unit?->id)],
            'symbol' => ['required', 'string', 'max:20'],
        ]);
    }

    /** Modification et trace dans la même transaction. */
    private function save(Unit $unit, array $data, string $action): void
    {
        DB::transaction(function () use ($unit, $data, $action) {
            $before = $unit->only(['name', 'symbol', 'is_active']);
            $unit->update($data);
            $this->log($action, $unit, $before);
        });
    }

    private function log(string $action, Unit $unit, ?array $before = null): void
    {
        $this->logger->record($action, 'referentials', $unit, before: $before, after: $unit->only(['name', 'symbol', 'is_active']), critical: true);
    }
}
