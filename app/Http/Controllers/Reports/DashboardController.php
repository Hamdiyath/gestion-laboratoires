<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Consumable;
use App\Models\Equipment;
use App\Models\Incident;
use App\Services\Reports\ReportScope;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ReportScope $scope): View
    {
        $data = $request->validate(['laboratory_id' => ['nullable', 'integer']]);
        $selected = $data['laboratory_id'] ?? null;
        $user = $request->user();
        $labs = $scope->labIds($user, $selected);
        $today = now('Africa/Porto-Novo');

        $equipment = Equipment::whereIn('laboratory_id', $labs);
        $consumables = Consumable::whereIn('laboratory_id', $labs);
        $outOfService = (clone $equipment)->where('status', '!=', 'in_service');

        $incidents = Incident::query()->visibleTo($user)->unresolved()
            ->when($selected, fn ($query) => $query->where('laboratory_id', $selected));

        return view('dashboard', [
            'laboratories' => $scope->laboratories($user),
            'selected' => $selected,
            'figures' => [
                [(clone $equipment)->count(), 'Matériels', 'border-[#123c80]'],
                [(clone $consumables)->count(), 'Consommables', 'border-[#2f5a9e]'],
                [$scope->sessions($user, $selected)->where('status', '!=', 'cancelled')
                    ->whereDate('date', '>=', $today->copy()->startOfWeek()->toDateString())
                    ->whereDate('date', '<=', $today->copy()->endOfWeek()->toDateString())
                    ->count(), 'TP cette semaine', 'border-[#f2a900]'],
                [(clone $outOfService)->count(), 'Matériels hors service', 'border-red-600'],
                [(clone $incidents)->count(), 'Incidents non résolus', 'border-red-600'],
            ],
            'lowStock' => (clone $consumables)->with('unit')->lowStock()->orderBy('name')->limit(10)->get(),
            'expiring' => (clone $consumables)->where('quantity', '>', 0)
                ->whereDate('expires_at', '<=', $today->copy()->addDays(30)->toDateString())
                ->orderBy('expires_at')->limit(10)->get(),
            'missingReports' => $scope->sessions($user, $selected)->with('teacher')
                ->where('status', 'approved')->whereDate('date', '<', $today->toDateString())
                ->orderBy('date')->limit(10)->get(),
            'incidents' => $incidents->with('equipment')->orderBy('occurred_on')->limit(10)->get(),
            'outOfService' => $outOfService->with('laboratory')->orderBy('name')->limit(10)->get(),
        ]);
    }
}
