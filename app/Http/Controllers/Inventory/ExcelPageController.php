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
            'laboratories' => Laboratory::query()->whereIn('id', $access->forRead()->labIds())->orderBy('name')->get(),
            'selectedLaboratoryId' => $request->integer('laboratory_id') ?: null,
            'datasets' => InventoryImport::HEADINGS,
            'labels' => ['equipment' => 'Matériel', 'consumables' => 'Consommables'],
            'canExport' => $access->canExport(),
            'canWrite' => $access->canWrite(),
        ]);
    }

    public function template(string $type, ExcelController $excelApi, InventoryAccess $access): BinaryFileResponse
    {
        abort_unless($access->canExport(), 403, 'Export non autorisé.');

        return $excelApi->template($type, $access->forRead());
    }

    public function export(Request $request, string $type, ExcelController $excelApi, InventoryAccess $access): BinaryFileResponse
    {
        abort_unless($access->canExport(), 403, 'Export non autorisé.');

        return $excelApi->export($request, $type, $access->forRead());
    }

    public function import(Request $request, string $type, ExcelController $excelApi, InventoryAccess $access): RedirectResponse
    {
        $result = $excelApi->import($request, $type, $access->forWrite())->getData(true);

        return redirect()->route('inventory.excel.index')->with('importResult', [
            'type' => $type,
            'imported' => $result['imported'],
            'errors' => $result['errors'],
        ]);
    }
}
