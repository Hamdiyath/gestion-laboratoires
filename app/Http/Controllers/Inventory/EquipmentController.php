<?php

namespace App\Http\Controllers\Inventory;

use App\Models\Equipment;
use App\Services\Audit\ActionLogger;
use App\Services\InventoryAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EquipmentController
{
    public function index(Request $request, InventoryAccess $access)
    {
        $f = $request->validate([
            'search' => 'nullable|string|max:100',
            'laboratory_id' => 'nullable|integer',
            'category_id' => 'nullable|integer',
            'status' => 'nullable|string',
            'per_page' => 'nullable|integer|between:1,100',
        ]);

        $query = $access->scope(Equipment::with('category'));

        foreach (['laboratory_id', 'category_id', 'status'] as $key) {
            if (! empty($f[$key])) {
                $query->where($key, $f[$key]);
            }
        }

        if (! empty($f['search'])) {
            $like = '%'.$f['search'].'%';
            $query->where(fn ($q) => $q->where('name', 'like', $like)
                ->orWhere('inventory_code', 'like', $like)
                ->orWhere('manufacturer', 'like', $like));
        }

        return $query->orderBy('name')->paginate($f['per_page'] ?? 20)->withQueryString();
    }

    public function store(Request $request, InventoryAccess $access)
    {
        $access->labIds();
        $data = $request->validate(Equipment::rules());
        $access->check((int) $data['laboratory_id']);
        $item = Equipment::create($data);
        app(ActionLogger::class)->record('create', 'inventory', $item, null, $item->toArray());

        return response()->json($item->refresh(), 201);
    }

    public function show(Equipment $equipment, InventoryAccess $access)
    {
        $access->check($equipment->laboratory_id);

        return $equipment->load('category');
    }

    public function update(Request $request, Equipment $equipment, InventoryAccess $access)
    {
        $access->check($equipment->laboratory_id);
        $data = $request->validate(Equipment::rules($equipment->id));
        $access->check((int) ($data['laboratory_id'] ?? $equipment->laboratory_id));
        $old = $equipment->toArray();
        $equipment->update($data);
        app(ActionLogger::class)->record('update', 'inventory', $equipment, $old, $equipment->toArray());

        return $equipment;
    }

    // Un matériel n'est pas effacé : il est réformé, pour garder l'historique.
    public function destroy(Equipment $equipment, InventoryAccess $access)
    {
        $access->check($equipment->laboratory_id);
        $old = $equipment->toArray();
        $equipment->update(['status' => 'retired']);
        app(ActionLogger::class)->record('retire', 'inventory', $equipment, $old, $equipment->toArray());

        return $equipment;
    }

    public function photo(Request $request, Equipment $equipment, InventoryAccess $access)
    {
        $access->check($equipment->laboratory_id);
        $request->validate(['photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:4096']);

        $old = $equipment->photo_path;
        $equipment->photo_path = $request->file('photo')->store('equipment', 'public');
        $equipment->save();

        if ($old) {
            Storage::disk('public')->delete($old);
        }

        app(ActionLogger::class)->record('photo', 'inventory', $equipment, null, null);

        return $equipment;
    }
}
