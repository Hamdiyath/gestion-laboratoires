<?php

namespace App\Http\Controllers\Inventory;

use App\Imports\InventoryImport;
use App\Models\Laboratory;
use App\Services\InventoryAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExcelPageController
{
    public function index(Request $request, InventoryAccess $access): View
    {
        return view('inventory.excel', [
            'laboratories' => Laboratory::query()->whereIn('id', $access->labIds())->orderBy('name')->get(),
            'selectedLaboratoryId' => $request->integer('laboratory_id') ?: null,
            'datasets' => InventoryImport::HEADINGS,
            'labels' => ['equipment' => 'Matériel', 'consumables' => 'Consommables'],
        ]);
    }

    public function template(string $type, ExcelController $excelApi, InventoryAccess $access): BinaryFileResponse
    {
        return $excelApi->template($type, $access);
    }

    public function export(Request $request, string $type, ExcelController $excelApi, InventoryAccess $access): BinaryFileResponse
    {
        return $excelApi->export($request, $type, $access);
    }

    public function import(Request $request, string $type, ExcelController $excelApi, InventoryAccess $access): RedirectResponse
    {
        $result = $excelApi->import($request, $type, $access)->getData(true);

        return redirect()->route('inventory.excel.index')->with('importResult', [
            'type' => $type,
            'imported' => $result['imported'],
            'errors' => $result['errors'],
        ]);
    }
}
