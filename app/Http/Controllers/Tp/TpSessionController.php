<?php

namespace App\Http\Controllers\Tp;

use App\Enums\RoleName;
use App\Exports\SimpleExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tp\StoreTpSessionRequest;
use App\Models\Classe;
use App\Models\Laboratory;
use App\Models\TpSession;
use App\Models\User;
use App\Services\Audit\ActionLogger;
use App\Services\Auth\AccessScope;
use App\Services\Tp\PlannableResources;
use App\Services\Tp\TpScheduler;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TpSessionController extends Controller
{
    public function __construct(private AccessScope $scope) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'period' => ['nullable', 'in:day,week,month'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'laboratory_id' => ['nullable', 'integer'],
            'classe_id' => ['nullable', 'integer'],
            'filiere_id' => ['nullable', 'integer'],
            'teacher_id' => ['nullable', 'integer'],
        ]);

        $visible = $this->visible($request->user())->whereIn('status', ['planned', 'approved']);
        $all = (clone $visible)->with(['laboratory', 'classe', 'filiere', 'teacher'])->get();

        foreach (['laboratory_id', 'classe_id', 'filiere_id', 'teacher_id'] as $field) {
            if (! empty($filters[$field])) {
                $visible->where($field, $filters[$field]);
            }
        }

        if (! empty($filters['date'])) {
            $date = Carbon::parse($filters['date']);
            $period = $filters['period'] ?? 'week';
            $from = $period === 'day' ? $date->copy() : ($period === 'week' ? $date->copy()->startOfWeek() : $date->copy()->startOfMonth());
            $to = $period === 'day' ? $date->copy() : ($period === 'week' ? $date->copy()->endOfWeek() : $date->copy()->endOfMonth());
            $visible->whereDate('date', '>=', $from->toDateString())->whereDate('date', '<=', $to->toDateString());
        }

        return view('tp.index', [
            'sessions' => $visible->with(['laboratory', 'classe', 'teacher', 'plannedEquipment', 'plannedConsumables.unit'])
                ->orderBy('date')->orderBy('start_time')->paginate(25)->withQueryString(),
            'laboratories' => $all->pluck('laboratory')->unique('id'),
            'classes' => $all->pluck('classe')->unique('id'),
            'filieres' => $all->pluck('filiere')->unique('id'),
            'teachers' => $all->pluck('teacher')->unique('id'),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();

        $laboratories = Laboratory::where('department_id', $user->department_id)
            ->where('is_active', true)->orderBy('name')->get();

        return view('tp.create', [
            'laboratories' => $laboratories,
            'classes' => Classe::whereIn('id', $this->scope->classeIds($user))
                ->where('is_active', true)->orderBy('name')->get(),
        ] + PlannableResources::forForm($laboratories->modelKeys()));
    }

    public function store(StoreTpSessionRequest $request, TpScheduler $scheduler, ActionLogger $logger): RedirectResponse
    {
        $user = $request->user();
        $data = $request->sessionData();

        // Hors périmètre : 404, sans révéler l'existence de la donnée.
        abort_unless(in_array((int) $data['classe_id'], $this->scope->classeIds($user), true), 404);
        abort_unless(Laboratory::whereKey($data['laboratory_id'])
            ->where('department_id', $user->department_id)->where('is_active', true)->exists(), 404);

        $session = $scheduler->schedule([
            ...$data,
            'filiere_id' => Classe::findOrFail($data['classe_id'])->filiere_id,
            'teacher_id' => $user->id,
        ], $user->id);
        $request->syncPlanned($session);

        $logger->record('tp.created', 'tp', after: ['code' => $session->code]);

        return redirect()->route('tp-sessions.index')->with('status', "Séance {$session->code} programmée.");
    }

    public function history(Request $request): View
    {
        [$query, $filters] = $this->historyQuery($request);

        return view('tp.history', ['sessions' => $query->paginate(25)->withQueryString(), 'filters' => $filters]);
    }

    /** Export Excel de l'historique, avec les mêmes droits et les mêmes filtres que l'écran. */
    public function export(Request $request): BinaryFileResponse
    {
        [$query] = $this->historyQuery($request);

        $rows = $query->get()->map(fn (TpSession $session) => [
            $session->code,
            $session->title,
            $session->teacher->name.' '.$session->teacher->first_name,
            $session->laboratory->name,
            $session->filiere->name,
            $session->date->format('d/m/Y'),
            substr($session->start_time, 0, 5),
            substr($session->end_time, 0, 5),
            $session->status->label(),
            $session->report?->content ?? $session->cancelled_reason,
            $session->equipment->pluck('name')->implode(', '),
            $session->consumables->map(fn ($item) => $item->name.' : '.(float) $item->pivot->quantity.' '.$item->unit?->name)->implode(', '),
        ])->all();

        return (new SimpleExport(
            ['Code', 'Intitulé', 'Professeur', 'Laboratoire', 'Filière', 'Date', 'Début', 'Fin', 'État', 'Rapport ou motif', 'Matériels', 'Consommables'],
            $rows,
        ))->download('historique_tp.xlsx');
    }

    private function historyQuery(Request $request): array
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ], ['to.after_or_equal' => 'La date de fin doit suivre la date de début.']);

        $query = $this->visible($request->user())->whereIn('status', ['completed', 'cancelled'])
            ->with(['laboratory', 'filiere', 'teacher', 'report', 'equipment', 'consumables.unit'])
            ->orderByDesc('date');

        if (! empty($filters['from'])) {
            $query->whereDate('date', '>=', $filters['from']);
        }
        if (! empty($filters['to'])) {
            $query->whereDate('date', '<=', $filters['to']);
        }

        return [$query, $filters];
    }

    /** Union des périmètres des rôles de l'utilisateur. */
    private function visible(User $user): Builder
    {
        return TpSession::query()->where(function (Builder $query) use ($user) {
            $query->whereIn('laboratory_id', $this->scope->laboratoryIds($user));

            if ($user->hasRole(RoleName::Teacher)) {
                $query->orWhere('teacher_id', $user->id);
            }

            if ($user->hasRole(RoleName::ClassHead)) {
                $query->orWhereIn('classe_id', $this->scope->classeIds($user));
            }
        });
    }
}
