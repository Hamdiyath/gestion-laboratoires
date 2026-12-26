<?php

namespace App\Http\Controllers\Inventory;

use App\Exports\SimpleExport;
use App\Models\Consumable;
use App\Models\Equipment;
use App\Models\StockMovement;
use App\Services\InventoryAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;

class ReportController
{
    public function added(Request $request, InventoryAccess $access)
    {
        [$from, $to, $lab] = $this->period($request);

        $equipment = $access->scope(Equipment::query())->whereBetween('created_at', [$from, $to])
            ->when($lab, fn ($q) => $q->where('laboratory_id', $lab))->get();
        $consumables = $access->scope(Consumable::query())->whereBetween('created_at', [$from, $to])
            ->when($lab, fn ($q) => $q->where('laboratory_id', $lab))->get();

        return [
            'equipment_count' => $equipment->count(),
            'equipment' => $equipment,
            'consumables_count' => $consumables->count(),
            'consumables' => $consumables,
        ];
    }

    public function usage(Request $request, InventoryAccess $access)
    {
        [$from, $to, $lab] = $this->period($request);

        $ids = $access->labIds();

        return StockMovement::with('consumable.unit')
            ->where('type', 'usage')
            ->whereBetween('created_at', [$from, $to])
            ->when($lab, fn ($q) => $q->whereHas('consumable', fn ($c) => $c->where('laboratory_id', $lab)))
            ->when($ids !== null, fn ($q) => $q->whereHas('consumable', fn ($c) => $c->whereIn('laboratory_id', $ids)))
            ->get()
            ->groupBy('consumable_id')
            ->map(fn ($group) => [
                'consumable' => $group->first()->consumable->name,
                'unit' => $group->first()->consumable->unit->name,
                'used' => round($group->sum('quantity'), 3),
                'remaining' => $group->first()->consumable->quantity,
            ])->values();
    }

    public function alerts(Request $request, InventoryAccess $access)
    {
        $lab = $request->integer('laboratory_id');
        $days = min(max($request->integer('days', 30), 1), 365);
        $base = fn () => $access->scope(Consumable::with('unit'))->when($lab, fn ($q) => $q->where('laboratory_id', $lab));

        return [
            'low_stock' => $base()->lowStock()->get(),
            'expiring' => $base()->where('quantity', '>', 0)
                ->whereDate('expires_at', '<=', now()->addDays($days))->get(), // périmés inclus
        ];
    }

    // État de besoins : ajouter ?format=xlsx pour l'export.
    public function needs(Request $request, InventoryAccess $access)
    {
        $lab = $request->integer('laboratory_id');

        // Réservé au chef de département et au chef de laboratoire.
        $needs = $access->scope(Consumable::with('laboratory', 'unit'), false)->lowStock()
            ->when($lab, fn ($q) => $q->where('laboratory_id', $lab))
            ->orderBy('laboratory_id')->orderBy('name')->get()
            ->map(fn ($c) => [
                'laboratory' => $c->laboratory->name,
                'name' => $c->name,
                'unit' => $c->unit->name,
                'quantity' => $c->quantity,
                'alert_threshold' => $c->alert_threshold,
                // Proposition : remonter le stock au double du seuil.
                'suggested_order' => round(max($c->alert_threshold * 2 - $c->quantity, 0), 3),
            ]);

        if ($request->query('format') === 'xlsx') {
            return Excel::download(new SimpleExport(
                ['Laboratoire', 'Désignation', 'Unité', 'Stock', 'Seuil', 'Quantité proposée'],
                $needs->map(fn ($row) => array_values($row))->all()
            ), 'etat_de_besoins.xlsx');
        }

        return $needs;
    }

    private function period(Request $request): array
    {
        $data = $request->validate([
            'from' => 'required|date',
            'to' => 'required|date|after_or_equal:from',
            'laboratory_id' => 'nullable|integer',
        ]);

        return [
            Carbon::parse($data['from'])->startOfDay(),
            Carbon::parse($data['to'])->endOfDay(),
            $data['laboratory_id'] ?? null,
        ];
    }
}
