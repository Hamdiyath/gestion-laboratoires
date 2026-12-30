<?php

namespace App\Http\Controllers\Audit;

use App\Http\Controllers\Controller;
use App\Models\ActionLog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Consultation du journal des actions (lecture seule). */
class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'user_id' => ['nullable', 'integer'],
            'module' => ['nullable', 'string', 'max:50'],
            'action' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        // Filtres combinables, du plus récent au plus ancien.
        $items = ActionLog::with('user')
            ->when($filters['user_id'] ?? null, fn ($q, $id) => $q->where('user_id', $id))
            ->when($filters['module'] ?? null, fn ($q, $module) => $q->where('module', $module))
            ->when($filters['action'] ?? null, fn ($q, $action) => $q->where('action', $action))
            ->when($filters['from'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '<=', $date))
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        // Le nom de la vue vient de la route, pour réutiliser l'écran existant.
        return view($request->route()->defaults['view'], [
            'items' => $items,
            'filters' => $filters,
            'modules' => ActionLog::distinct()->orderBy('module')->pluck('module'),
            'actions' => ActionLog::distinct()->orderBy('action')->pluck('action'),
        ]);
    }
}
