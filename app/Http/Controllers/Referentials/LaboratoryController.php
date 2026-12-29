<?php

namespace App\Http\Controllers\Referentials;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Http\Requests\Referentials\SaveLaboratoryRequest;
use App\Models\Department;
use App\Models\Laboratory;
use App\Models\User;
use App\Services\Referentials\LaboratoryService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LaboratoryController extends Controller
{
    use FiltersReferentials;

    /** Liste limitée aux laboratoires visibles par l'utilisateur. */
    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);

        $items = $this->applyFilters(Laboratory::visibleTo($request->user())->with(['department', 'users.roles']), $filters)
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.laboratories.index', ['items' => $items, 'filters' => $filters]);
    }

    public function create(Request $request, LaboratoryService $service): View
    {
        abort_unless($service->canCreate($request->user()), 403);

        return view('admin.laboratories.create', [
            'action' => route('admin.laboratories.store'),
            'method' => 'POST',
            'full' => true,
        ] + $this->options($request->user()));
    }

    public function store(SaveLaboratoryRequest $request, LaboratoryService $service): RedirectResponse
    {
        $service->create($request->validated());

        return redirect()->route('admin.laboratories.index')->with('status', 'Laboratoire créé.');
    }

    public function edit(Request $request, Laboratory $laboratory, LaboratoryService $service): View
    {
        $service->ensureVisible($request->user(), $laboratory);

        return view('admin.laboratories.create', [
            'laboratory' => $laboratory,
            'values' => $laboratory->only(['name', 'code', 'location', 'description', 'department_id'])
                + ['user_ids' => $service->headIds($laboratory)],
            'action' => route('admin.laboratories.update', $laboratory),
            'method' => 'PUT',
            'full' => $service->canManage($request->user(), $laboratory),
        ] + $this->options($request->user()));
    }

    public function update(SaveLaboratoryRequest $request, Laboratory $laboratory, LaboratoryService $service): RedirectResponse
    {
        $service->update($laboratory, $request->validated(), $request->full());

        return redirect()->route('admin.laboratories.index')->with('status', 'Laboratoire modifié.');
    }

    public function status(Request $request, Laboratory $laboratory, LaboratoryService $service): RedirectResponse
    {
        $service->ensureVisible($request->user(), $laboratory);
        abort_unless($service->canManage($request->user(), $laboratory), 403);

        $request->validate(['is_active' => ['required', 'boolean']]);
        $service->setActive($laboratory, $request->boolean('is_active'));

        return redirect()->route('admin.laboratories.index')->with('status', 'État du laboratoire modifié.');
    }

    /** Listes déroulantes, limitées au département hors administrateur. */
    private function options(User $user): array
    {
        $all = $user->hasRole(RoleName::TechnicalAdmin);

        return [
            'departments' => Department::where('is_active', true)
                ->when(! $all, fn ($query) => $query->where('id', $user->department_id))
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all(),
            'heads' => User::where('is_active', true)
                ->when(! $all, fn ($query) => $query->where('department_id', $user->department_id))
                ->whereHas('roles', fn ($query) => $query->where('roles.name', RoleName::LaboratoryHead->value))
                ->orderBy('name')
                ->get()
                ->mapWithKeys(fn (User $head) => [$head->id => $head->name.' '.$head->first_name])
                ->all(),
        ];
    }
}
