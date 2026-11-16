<?php

namespace App\Http\Controllers;

use App\Enums\InventoryKind;
use App\Http\Requests\ImportInventoryRequest;
use App\Models\Laboratory;
use App\Services\Inventory\ImportAnalysis;
use App\Services\Inventory\ImportError;
use App\Services\Inventory\InventoryImport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Import in two steps: the file is checked and previewed, then imported once the user confirms.
 * Between the two, the file waits on the private disk and its reference stays in the session.
 */
class InventoryImportController extends Controller
{
    private const SESSION_KEY = 'pending_import';

    /**
     * At most this many errors are kept for display; the total is shown alongside.
     */
    private const SHOWN_ERRORS = 200;

    public function create(Request $request): View
    {
        abort_unless($request->user()->managesInventory(), 403);

        return view('inventory.import', [
            'kinds' => InventoryKind::cases(),
            'selectedKind' => InventoryKind::tryFrom((string) $request->query('kind')) ?? InventoryKind::Equipment,
            'laboratories' => Laboratory::query()->manageableBy($request->user())->orderBy('name')->get(),
        ]);
    }

    public function store(ImportInventoryRequest $request, InventoryImport $import): RedirectResponse
    {
        $this->discardPending($request);

        $path = $request->file('file')->store('imports', 'local');
        $analysis = $import->analyse(Storage::disk('local')->path($path), $request->kind());

        if ($analysis->hasErrors()) {
            Storage::disk('local')->delete($path);

            return $this->backWithReport($request->kind(), $request->integer('laboratory_id'), $request->file('file')->getClientOriginalName(), $analysis);
        }

        $request->session()->put(self::SESSION_KEY, [
            'path' => $path,
            'kind' => $request->kind()->value,
            'laboratory_id' => $request->integer('laboratory_id'),
            'file_name' => $request->file('file')->getClientOriginalName(),
        ]);

        return redirect()->route('inventory.import.preview');
    }

    public function preview(Request $request, InventoryImport $import): View|RedirectResponse
    {
        $pending = $this->pending($request);

        if ($pending === null) {
            return redirect()->route('inventory.import.create');
        }

        $kind = InventoryKind::from($pending['kind']);

        return view('inventory.import-preview', [
            'kind' => $kind,
            'laboratory' => Laboratory::query()->findOrFail($pending['laboratory_id']),
            'fileName' => $pending['file_name'],
            'rows' => $import->analyse(Storage::disk('local')->path($pending['path']), $kind)->rows,
        ]);
    }

    public function confirm(Request $request, InventoryImport $import): RedirectResponse
    {
        $pending = $this->pending($request);

        if ($pending === null) {
            return redirect()->route('inventory.import.create');
        }

        $kind = InventoryKind::from($pending['kind']);
        $laboratory = Laboratory::query()->findOrFail($pending['laboratory_id']);
        abort_unless($request->user()->canManage($laboratory), 403);

        // Checked again: the inventory may have changed since the preview (a code taken meanwhile…).
        $analysis = $import->analyse(Storage::disk('local')->path($pending['path']), $kind);
        $this->discardPending($request);

        if ($analysis->hasErrors()) {
            return $this->backWithReport($kind, $laboratory->id, $pending['file_name'], $analysis);
        }

        $count = $import->commit($analysis, $kind, $laboratory);

        return redirect()
            ->route($kind === InventoryKind::Equipment ? 'equipment.index' : 'consumables.index', ['laboratory_id' => $laboratory->id])
            ->with('status', trans_choice(':count ligne importée dans :laboratory.|:count lignes importées dans :laboratory.', $count, [
                'laboratory' => $laboratory->name,
            ]));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->discardPending($request);

        return redirect()->route('inventory.import.create')->with('status', 'Import annulé : rien n\'a été enregistré.');
    }

    private function backWithReport(InventoryKind $kind, int $laboratoryId, string $fileName, ImportAnalysis $analysis): RedirectResponse
    {
        return redirect()
            ->route('inventory.import.create', ['kind' => $kind->value])
            ->withInput(['kind' => $kind->value, 'laboratory_id' => $laboratoryId])
            ->with('importReport', [
                'file_name' => $fileName,
                'total' => count($analysis->errors),
                'errors' => array_map(
                    fn (ImportError $error) => $error->toArray(),
                    array_slice($analysis->errors, 0, self::SHOWN_ERRORS),
                ),
            ]);
    }

    /**
     * @return array{path: string, kind: string, laboratory_id: int, file_name: string}|null
     */
    private function pending(Request $request): ?array
    {
        $pending = $request->session()->get(self::SESSION_KEY);

        if ($pending === null || ! Storage::disk('local')->exists($pending['path'])) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        return $pending;
    }

    private function discardPending(Request $request): void
    {
        $pending = $request->session()->pull(self::SESSION_KEY);

        if ($pending !== null) {
            Storage::disk('local')->delete($pending['path']);
        }
    }
}
