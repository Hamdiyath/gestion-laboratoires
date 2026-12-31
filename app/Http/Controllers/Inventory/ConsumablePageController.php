<?php

namespace App\Http\Controllers\Inventory;

use App\Models\Category;
use App\Models\Consumable;
use App\Models\Laboratory;
use App\Models\Unit;
use App\Services\InventoryAccess;
use App\Services\StockService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ConsumablePageController
{
    public function index(Request $request, ConsumableController $consumableApi, InventoryAccess $access): View
    {
        $consumables = $consumableApi->index($request, $access);
        $consumables->getCollection()->load(['laboratory', 'category', 'unit']);

        return view('inventory.consumables.index', [
            'consumables' => $consumables,
            'filters' => $request->only(['search', 'laboratory_id', 'category_id', 'low_stock', 'per_page']),
            'laboratories' => Laboratory::query()->whereIn('id', $access->labIds())->orderBy('name')->get(),
            'categories' => Category::query()->where('type', 'consumable')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function create(InventoryAccess $access): View
    {
        return view('inventory.consumables.form', [
            'consumable' => new Consumable,
            ...$this->formOptions($access),
        ]);
    }

    public function store(Request $request, ConsumableController $consumableApi, StockService $stock, InventoryAccess $access): RedirectResponse
    {
        $consumableApi->store($request, $stock, $access);

        return redirect()->route('inventory.consumables.index')->with('status', 'Consommable ajouté à l’inventaire.');
    }

    public function edit(Consumable $consumable, ConsumableController $consumableApi, InventoryAccess $access): View
    {
        $consumable = $consumableApi->show($consumable, $access);

        return view('inventory.consumables.form', [
            'consumable' => $consumable,
            ...$this->formOptions($access),
        ]);
    }

    public function update(Request $request, Consumable $consumable, ConsumableController $consumableApi, InventoryAccess $access): RedirectResponse
    {
        $consumableApi->update($request, $consumable, $access);

        return redirect()->route('inventory.consumables.index')->with('status', 'Fiche consommable mise à jour.');
    }

    public function show(Consumable $consumable, ConsumableController $consumableApi, InventoryAccess $access): View
    {
        $consumable = $consumableApi->show($consumable, $access)->load('laboratory');
        $movements = $consumableApi->movements($consumable, $access);

        return view('inventory.consumables.show', [
            'consumable' => $consumable,
            'movements' => $movements,
        ]);
    }

    public function move(Request $request, Consumable $consumable, ConsumableController $consumableApi, StockService $stock, InventoryAccess $access): RedirectResponse
    {
        $consumableApi->move($request, $consumable, $stock, $access);

        return redirect()->route('inventory.consumables.show', $consumable)->with('status', 'Mouvement de stock enregistré.');
    }

    /**
     * @return array{laboratories: Collection, categories: Collection, units: Collection}
     */
    private function formOptions(InventoryAccess $access): array
    {
        return [
            'laboratories' => Laboratory::query()->whereIn('id', $access->labIds())->orderBy('name')->get(),
            'categories' => Category::query()->where('type', 'consumable')->where('is_active', true)->orderBy('name')->get(),
            'units' => Unit::query()->where('is_active', true)->orderBy('name')->get(),
        ];
    }
}
