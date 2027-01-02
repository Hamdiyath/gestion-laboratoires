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
        $read = $access->forRead();
        $consumables = $consumableApi->index($request, $read);
        $consumables->getCollection()->load(['laboratory', 'category', 'unit']);

        return view('inventory.consumables.index', [
            'consumables' => $consumables,
            'filters' => $request->only(['search', 'laboratory_id', 'category_id', 'low_stock', 'per_page']),
            'laboratories' => Laboratory::query()->whereIn('id', $read->labIds())->orderBy('name')->get(),
            'categories' => Category::query()->where('type', 'consumable')->where('is_active', true)->orderBy('name')->get(),
            'canWrite' => $access->canWrite(),
        ]);
    }

    public function create(InventoryAccess $access): View
    {
        $write = $access->forWrite();

        return view('inventory.consumables.form', [
            'consumable' => new Consumable,
            ...$this->formOptions($write),
        ]);
    }

    public function store(Request $request, ConsumableController $consumableApi, StockService $stock, InventoryAccess $access): RedirectResponse
    {
        $consumableApi->store($request, $stock, $access->forWrite());

        return redirect()->route('inventory.consumables.index')->with('status', 'Consommable ajouté à l’inventaire.');
    }

    public function edit(Consumable $consumable, ConsumableController $consumableApi, InventoryAccess $access): View
    {
        $write = $access->forWrite();
        $consumable = $consumableApi->show($consumable, $write);

        return view('inventory.consumables.form', [
            'consumable' => $consumable,
            ...$this->formOptions($write),
        ]);
    }

    public function update(Request $request, Consumable $consumable, ConsumableController $consumableApi, InventoryAccess $access): RedirectResponse
    {
        $consumableApi->update($request, $consumable, $access->forWrite());

        return redirect()->route('inventory.consumables.index')->with('status', 'Fiche consommable mise à jour.');
    }

    public function show(Consumable $consumable, ConsumableController $consumableApi, InventoryAccess $access): View
    {
        $read = $access->forRead();
        $consumable = $consumableApi->show($consumable, $read)->load('laboratory');
        $movements = $consumableApi->movements($consumable, $read);

        return view('inventory.consumables.show', [
            'consumable' => $consumable,
            'movements' => $movements,
            'canWrite' => $access->canWrite(),
        ]);
    }

    public function move(Request $request, Consumable $consumable, ConsumableController $consumableApi, StockService $stock, InventoryAccess $access): RedirectResponse
    {
        $consumableApi->move($request, $consumable, $stock, $access->forWrite());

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
