<?php

namespace App\Http\Controllers\Inventory;

use App\Models\Category;
use App\Models\Equipment;
use App\Models\Laboratory;
use App\Services\InventoryAccess;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EquipmentPageController
{
    public function index(Request $request, EquipmentController $equipmentApi, InventoryAccess $access): View
    {
        $read = $access->forRead();
        $equipment = $equipmentApi->index($request, $read);
        $equipment->getCollection()->load(['laboratory', 'category']);

        return view('inventory.equipment.index', [
            'equipment' => $equipment,
            'filters' => $request->only(['search', 'laboratory_id', 'category_id', 'status', 'per_page']),
            'laboratories' => Laboratory::query()->whereIn('id', $read->labIds())->orderBy('name')->get(),
            'categories' => Category::query()->where('type', 'equipment')->where('is_active', true)->orderBy('name')->get(),
            'statuses' => Equipment::STATUSES,
            'canWrite' => $access->canWrite(),
        ]);
    }

    public function create(InventoryAccess $access): View
    {
        $write = $access->forWrite();

        return view('inventory.equipment.form', [
            'equipment' => new Equipment,
            ...$this->formOptions($write),
        ]);
    }

    public function store(Request $request, EquipmentController $equipmentApi, InventoryAccess $access): RedirectResponse
    {
        $write = $access->forWrite();
        $request->validate(['photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096']]);
        $response = $equipmentApi->store($request, $write);
        $equipment = Equipment::query()->findOrFail($response->getData(true)['id']);

        if ($request->hasFile('photo')) {
            $equipmentApi->photo($request, $equipment, $write);
        }

        return redirect()->route('inventory.equipment.index')->with('status', 'Matériel ajouté à l’inventaire.');
    }

    public function show(Equipment $equipment, EquipmentController $equipmentApi, InventoryAccess $access): View
    {
        $equipment = $equipmentApi->show($equipment, $access->forRead())->load('laboratory');

        return view('inventory.equipment.show', [
            'equipment' => $equipment,
            'canWrite' => $access->canWrite(),
        ]);
    }

    public function edit(Equipment $equipment, EquipmentController $equipmentApi, InventoryAccess $access): View
    {
        $write = $access->forWrite();
        $equipment = $equipmentApi->show($equipment, $write);

        return view('inventory.equipment.form', [
            'equipment' => $equipment,
            ...$this->formOptions($write),
        ]);
    }

    public function update(Request $request, Equipment $equipment, EquipmentController $equipmentApi, InventoryAccess $access): RedirectResponse
    {
        $write = $access->forWrite();
        $request->validate(['photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096']]);
        $equipmentApi->update($request, $equipment, $write);

        if ($request->hasFile('photo')) {
            $equipmentApi->photo($request, $equipment, $write);
        }

        return redirect()->route('inventory.equipment.index')->with('status', 'Fiche matériel mise à jour.');
    }

    public function retire(Equipment $equipment, EquipmentController $equipmentApi, InventoryAccess $access): RedirectResponse
    {
        $equipmentApi->destroy($equipment, $access->forWrite());

        return redirect()->route('inventory.equipment.index')->with('status', 'Matériel réformé.');
    }

    /**
     * @return array{laboratories: Collection, categories: Collection}
     */
    private function formOptions(InventoryAccess $access): array
    {
        $laboratoryIds = $access->labIds();

        return [
            'laboratories' => Laboratory::query()->whereIn('id', $laboratoryIds)->orderBy('name')->get(),
            'categories' => Category::query()->where('type', 'equipment')->where('is_active', true)->orderBy('name')->get(),
        ];
    }
}
