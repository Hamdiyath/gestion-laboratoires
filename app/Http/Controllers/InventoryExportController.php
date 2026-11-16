<?php

namespace App\Http\Controllers;

use App\Enums\InventoryKind;
use App\Http\Requests\FilterConsumablesRequest;
use App\Http\Requests\FilterEquipmentRequest;
use App\Models\Consumable;
use App\Models\Equipment;
use App\Services\Inventory\InventorySpreadsheet;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Exports what the list shows: same visibility, same filters.
 */
class InventoryExportController extends Controller
{
    public function equipment(FilterEquipmentRequest $request, InventorySpreadsheet $spreadsheet): BinaryFileResponse
    {
        $items = Equipment::query()
            ->visibleTo($request->user())
            ->filter($request->filters())
            ->with('laboratory')
            ->orderBy('name')
            ->orderBy('id')
            ->lazy();

        return $this->download($spreadsheet->export(InventoryKind::Equipment, $items), InventoryKind::Equipment);
    }

    public function consumables(FilterConsumablesRequest $request, InventorySpreadsheet $spreadsheet): BinaryFileResponse
    {
        $items = Consumable::query()
            ->visibleTo($request->user())
            ->filter($request->filters())
            ->with('laboratory')
            ->orderBy('name')
            ->orderBy('id')
            ->lazy();

        return $this->download($spreadsheet->export(InventoryKind::Consumables, $items), InventoryKind::Consumables);
    }

    public function template(InventoryKind $kind, InventorySpreadsheet $spreadsheet): BinaryFileResponse
    {
        return response()
            ->download($spreadsheet->template($kind), $kind->fileName('modele-import'))
            ->deleteFileAfterSend();
    }

    private function download(string $path, InventoryKind $kind): BinaryFileResponse
    {
        return response()
            ->download($path, $kind->fileName(now()->format('Y-m-d')))
            ->deleteFileAfterSend();
    }
}
