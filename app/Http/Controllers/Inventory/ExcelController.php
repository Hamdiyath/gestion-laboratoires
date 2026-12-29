<?php

namespace App\Http\Controllers\Inventory;

use App\Exports\SimpleExport;
use App\Imports\InventoryImport;
use App\Models\Consumable;
use App\Models\Equipment;
use App\Services\InventoryAccess;
use Illuminate\Http\Request;

class ExcelController
{
    public function template(string $type, InventoryAccess $access)
    {
        $access->labIds();

        return (new SimpleExport($this->headings($type), []))->download("modele_$type.xlsx");
    }

    public function import(Request $request, string $type, InventoryAccess $access)
    {
        $access->labIds();
        $this->headings($type);
        $request->validate(['file' => 'required|file|mimes:xlsx,csv,txt|extensions:xlsx,csv,txt|max:5120']);

        $import = new InventoryImport($type);
        $import->import($request->file('file'));

        return response()->json(['imported' => $import->imported, 'errors' => $import->errors]);
    }

    public function export(Request $request, string $type, InventoryAccess $access)
    {
        $headings = $this->headings($type);
        $query = $access->scope($type === 'equipment'
            ? Equipment::with('laboratory', 'category')
            : Consumable::with('laboratory', 'category', 'unit'));

        if ($request->filled('laboratory_id')) {
            $query->where('laboratory_id', $request->integer('laboratory_id'));
        }

        $rows = $query->orderBy('name')->get()->map(function ($item) use ($headings) {
            $values = $this->values($item);

            return array_map(fn ($h) => $values[$h] ?? null, $headings);
        })->all();

        return (new SimpleExport($headings, $rows))->download("$type.xlsx");
    }

    public function sheet(Equipment $equipment, InventoryAccess $access)
    {
        $access->check($equipment->laboratory_id);
        $values = $this->values($equipment);
        $rows = collect(InventoryImport::HEADINGS['equipment'])
            ->map(fn ($h) => [$h, $values[$h] ?? null])->all();

        return (new SimpleExport(['Champ', 'Valeur'], $rows))->download("fiche_{$equipment->id}.xlsx");
    }

    private function values($item): array
    {
        $values = $item->toArray();
        $values['laboratory_code'] = $item->laboratory->code;
        $values['category'] = $item->category?->name;

        if ($item instanceof Consumable) {
            $values['unit'] = $item->unit->name;
        }

        return $values;
    }

    private function headings(string $type): array
    {
        abort_unless(isset(InventoryImport::HEADINGS[$type]), 404);

        return InventoryImport::HEADINGS[$type];
    }
}
