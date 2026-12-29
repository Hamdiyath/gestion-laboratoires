<?php

namespace App\Http\Controllers\Reports;

use App\Exports\SimpleExport;
use App\Http\Controllers\Controller;
use App\Models\Consumable;
use App\Models\Equipment;
use App\Services\Reports\ReportScope;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class NeedsController extends Controller
{
    public function __invoke(Request $request, ReportScope $scope)
    {
        $data = $request->validate(['laboratory_id' => ['nullable', 'integer'], 'format' => ['nullable', 'in:xlsx']]);
        $labs = $scope->labIds($request->user(), $data['laboratory_id'] ?? null);
        $base = fn () => Consumable::with(['unit', 'laboratory'])->whereIn('laboratory_id', $labs)->orderBy('name');

        $lowStock = $base()->lowStock()->get();
        $expiring = $base()->where('quantity', '>', 0)
            ->whereDate('expires_at', '<=', now()->addDays(30)->toDateString())->get();
        $equipment = Equipment::with('laboratory')->whereIn('laboratory_id', $labs)
            ->where('status', '!=', 'in_service')->orderBy('name')->get();

        if (($data['format'] ?? null) === 'xlsx') {
            $rows = $lowStock->map(fn ($c) => ['Stock faible', $c->laboratory->name, $c->name, $c->quantity.' '.$c->unit?->name, 'Seuil : '.$c->alert_threshold])
                ->concat($expiring->map(fn ($c) => ['Péremption', $c->laboratory->name, $c->name, $c->quantity.' '.$c->unit?->name, $c->expires_at->format('d/m/Y')]))
                ->concat($equipment->map(fn ($e) => ['Matériel hors service', $e->laboratory->name, $e->name, $e->inventory_code, __(SearchController::EQUIPMENT_STATUSES[$e->status] ?? $e->status)]))
                ->all();

            return Excel::download(new SimpleExport(['Besoin', 'Laboratoire', 'Désignation', 'Stock ou code', 'Détail'], $rows), 'etat_de_besoins.xlsx');
        }

        return view('reports.needs', [
            'laboratories' => $scope->laboratories($request->user()),
            'selected' => $data['laboratory_id'] ?? null,
            'lowStock' => $lowStock,
            'expiring' => $expiring,
            'equipment' => $equipment,
        ]);
    }
}
