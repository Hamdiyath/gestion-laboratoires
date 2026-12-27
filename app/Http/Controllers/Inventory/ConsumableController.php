<?php

namespace App\Http\Controllers\Inventory;

use App\Models\Consumable;
use App\Services\Audit\ActionLogger;
use App\Services\InventoryAccess;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ConsumableController
{
    public function index(Request $request, InventoryAccess $access)
    {
        $query = $access->scope(Consumable::with('category', 'unit'));

        foreach (['laboratory_id', 'category_id'] as $key) {
            if ($request->filled($key)) {
                $query->where($key, $request->integer($key));
            }
        }

        if ($request->filled('search')) {
            $query->where('name', 'like', '%'.$request->string('search').'%');
        }

        if ($request->boolean('low_stock')) {
            $query->lowStock();
        }

        return $query->orderBy('name')->paginate(min(max($request->integer('per_page', 20), 1), 100))->withQueryString();
    }

    public function store(Request $request, StockService $stock, InventoryAccess $access)
    {
        $access->labIds();
        $data = $request->validate($this->rules($request) + ['quantity' => 'nullable|numeric|min:0|max:999999999']);
        $access->check((int) $data['laboratory_id']);

        $item = DB::transaction(function () use ($data, $stock) {
            $item = Consumable::create($data);
            app(ActionLogger::class)->record('create', 'inventory', $item, null, $item->toArray());

            if (($data['quantity'] ?? 0) > 0) {
                $stock->move($item->id, 'entry', (float) $data['quantity'], null, 'Stock initial');
            }

            return $item;
        });

        return response()->json($item->refresh(), 201);
    }

    public function show(Consumable $consumable, InventoryAccess $access)
    {
        $access->check($consumable->laboratory_id);

        return $consumable->load('category', 'unit');
    }

    public function update(Request $request, Consumable $consumable, InventoryAccess $access)
    {
        $access->check($consumable->laboratory_id);
        $data = $request->validate($this->rules($request, $consumable));
        $access->check((int) ($data['laboratory_id'] ?? $consumable->laboratory_id));
        $old = $consumable->toArray();
        $consumable->update($data);
        app(ActionLogger::class)->record('update', 'inventory', $consumable, $old, $consumable->toArray());

        return $consumable;
    }

    public function destroy(Consumable $consumable, InventoryAccess $access)
    {
        $access->check($consumable->laboratory_id);
        abort_if($consumable->movements()->exists(), 409, 'Ce consommable a un historique : suppression impossible.');
        $consumable->delete();
        app(ActionLogger::class)->record('delete', 'inventory', $consumable, $consumable->toArray(), null);

        return response()->noContent();
    }

    public function movements(Consumable $consumable, InventoryAccess $access)
    {
        $access->check($consumable->laboratory_id);

        return $consumable->movements()->latest('id')->paginate(20);
    }

    public function move(Request $request, Consumable $consumable, StockService $stock, InventoryAccess $access)
    {
        $access->check($consumable->laboratory_id);
        $data = $request->validate([
            'type' => 'required|in:entry,usage',
            'quantity' => 'required|numeric|min:0.001|max:999999999',
            'tp_id' => 'nullable|integer',
            'note' => 'nullable|string|max:255',
        ]);

        return response()->json($stock->move(
            $consumable->id, $data['type'], (float) $data['quantity'], $data['tp_id'] ?? null, $data['note'] ?? null
        ), 201);
    }

    private function rules(Request $request, ?Consumable $item = null): array
    {
        $req = $item ? 'sometimes' : 'required';
        $lab = $request->input('laboratory_id', $item?->laboratory_id);
        $unit = $request->input('unit_id', $item?->unit_id);

        return [
            'laboratory_id' => [$req, 'integer', 'exists:laboratories,id'],
            'category_id' => ['nullable', 'exists:categories,id,type,consumable'],
            'name' => [$req, 'string', 'max:255', Rule::unique('consumables')
                ->where('laboratory_id', $lab)->where('unit_id', $unit)->ignore($item?->id)],
            'unit_id' => [$req, 'integer', 'exists:units,id'],
            'alert_threshold' => ['sometimes', 'numeric', 'min:0', 'max:999999999'],
            'expires_at' => ['nullable', 'date'],
        ];
    }
}
