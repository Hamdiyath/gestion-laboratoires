<?php

namespace App\Http\Controllers\Reports;

use App\Enums\IncidentStatus;
use App\Enums\TpStatus;
use App\Exports\SimpleExport;
use App\Http\Controllers\Controller;
use App\Models\Classe;
use App\Models\Equipment;
use App\Models\Filiere;
use App\Models\Incident;
use App\Models\StockMovement;
use App\Models\TpSession;
use App\Services\Auth\AccessScope;
use App\Services\Reports\ReportScope;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SearchController extends Controller
{
    public const MODULES = ['equipment' => 'Matériels ajoutés', 'consumables' => 'Consommables utilisés', 'tp_sessions' => 'TP réalisés', 'incidents' => 'Incidents signalés'];

    public const EQUIPMENT_STATUSES = ['in_service' => 'En service', 'broken' => 'En panne', 'lost' => 'Perdu', 'retired' => 'Réformé'];

    public function __invoke(Request $request, ReportScope $scope, AccessScope $access)
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'module' => ['nullable', 'in:'.implode(',', array_keys(self::MODULES))],
            'laboratory_id' => ['nullable', 'integer'],
            'filiere_id' => ['nullable', 'integer'],
            'classe_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'string', 'max:20'],
            'format' => ['nullable', 'in:xlsx'],
        ]);

        $user = $request->user();
        $module = $filters['module'] ?? 'tp_sessions';
        $from = Carbon::parse($filters['from'] ?? now()->startOfMonth())->startOfDay();
        $to = Carbon::parse($filters['to'] ?? now())->endOfDay();
        $labs = $scope->labIds($user, $filters['laboratory_id'] ?? null);

        $rows = match ($module) {
            'equipment' => Equipment::with('laboratory')->whereIn('laboratory_id', $labs)
                ->whereBetween('created_at', [$from, $to])
                ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
                ->orderBy('created_at')->get()
                ->map(fn ($e) => [$e->inventory_code, $e->name, $e->laboratory->name, $e->created_at->format('d/m/Y')]),
            'consumables' => StockMovement::with(['consumable.unit', 'consumable.laboratory'])
                ->where('type', 'usage')->whereBetween('created_at', [$from, $to])
                ->whereHas('consumable', fn ($q) => $q->whereIn('laboratory_id', $labs))
                ->orderBy('created_at')->get()
                ->map(fn ($m) => [
                    TpSession::find($m->tp_id)?->code ?? '',
                    $m->consumable->name.' : '.$m->quantity.' '.$m->consumable->unit?->name,
                    $m->consumable->laboratory->name,
                    $m->created_at->format('d/m/Y'),
                ]),
            'incidents' => Incident::query()->visibleTo($user)->with(['equipment', 'laboratory'])
                ->when($filters['laboratory_id'] ?? null, fn ($q, $id) => $q->where('laboratory_id', $id))
                ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
                ->whereDate('occurred_on', '>=', $from->toDateString())->whereDate('occurred_on', '<=', $to->toDateString())
                ->orderBy('occurred_on')->get()
                ->map(fn ($i) => [$i->code, $i->type->label().' : '.$i->equipment?->name, $i->laboratory?->name, $i->occurred_on->format('d/m/Y')]),
            default => $scope->sessions($user, $filters['laboratory_id'] ?? null)->with('laboratory')
                ->whereDate('date', '>=', $from->toDateString())->whereDate('date', '<=', $to->toDateString())
                ->where('status', $filters['status'] ?? TpStatus::Completed->value)
                ->when($filters['filiere_id'] ?? null, fn ($q, $id) => $q->where('filiere_id', $id))
                ->when($filters['classe_id'] ?? null, fn ($q, $id) => $q->where('classe_id', $id))
                ->orderBy('date')->get()
                ->map(fn ($s) => [$s->code, $s->title, $s->laboratory->name, $s->date->format('d/m/Y')]),
        };

        if (($filters['format'] ?? null) === 'xlsx') {
            return (new SimpleExport(['Code', 'Désignation', 'Laboratoire', 'Date'], $rows->all()))->download('consultation.xlsx');
        }

        return view('reports.search', [
            'rows' => $rows,
            'module' => $module,
            'filters' => $filters + ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'laboratories' => $scope->laboratories($user),
            'filieres' => Filiere::whereIn('id', $access->filiereIds($user))->orderBy('name')->get(),
            'classes' => Classe::whereIn('id', $access->classeIds($user))->orderBy('name')->get(),
            'statuses' => collect(TpStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all() + self::EQUIPMENT_STATUSES
                + collect(IncidentStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all(),
        ]);
    }
}
