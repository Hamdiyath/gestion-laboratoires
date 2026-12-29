<?php

namespace App\Http\Controllers\Reports;

use App\Exports\SimpleExport;
use App\Http\Controllers\Controller;
use App\Models\ActionLog;
use App\Models\User;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class AuditLogController extends Controller
{
    public function __invoke(Request $request)
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'user_id' => ['nullable', 'integer'],
            'action' => ['nullable', 'string', 'max:100'],
            'module' => ['nullable', 'string', 'max:100'],
            'format' => ['nullable', 'in:xlsx'],
        ]);

        $query = ActionLog::with('user')
            ->when($filters['from'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '<=', $date))
            ->when($filters['user_id'] ?? null, fn ($q, $id) => $q->where('user_id', $id))
            ->when($filters['action'] ?? null, fn ($q, $action) => $q->where('action', $action))
            ->when($filters['module'] ?? null, fn ($q, $module) => $q->where('module', $module))
            ->latest('id');

        if (($filters['format'] ?? null) === 'xlsx') {
            $rows = $query->limit(5000)->get()->map(fn ($log) => [
                $log->created_at?->format('d/m/Y H:i'),
                trim($log->user?->name.' '.$log->user?->first_name),
                $log->action,
                $log->module,
                $log->ip_address,
            ])->all();

            return Excel::download(new SimpleExport(['Date', 'Utilisateur', 'Action', 'Module', 'Adresse réseau'], $rows), 'journal.xlsx');
        }

        return view('reports.audit-logs', [
            'logs' => $query->paginate(25)->withQueryString(),
            'filters' => $filters,
            'users' => User::orderBy('name')->get(),
            'actions' => ActionLog::distinct()->orderBy('action')->pluck('action'),
            'modules' => ActionLog::distinct()->orderBy('module')->pluck('module'),
        ]);
    }
}
