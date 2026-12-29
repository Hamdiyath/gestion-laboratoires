<?php

namespace App\Http\Controllers\Referentials;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Http\Requests\Referentials\SaveDepartmentRequest;
use App\Models\Department;
use App\Models\User;
use App\Services\Referentials\ReferentialService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    use FiltersReferentials;

    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);

        $items = $this->applyFilters(Department::query()->with('head'), $filters)
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.departments.index', ['items' => $items, 'filters' => $filters]);
    }

    public function create(): View
    {
        return view('admin.departments.create', [
            'action' => route('admin.departments.store'),
            'method' => 'POST',
            'heads' => [],
        ]);
    }

    public function store(SaveDepartmentRequest $request, ReferentialService $service): RedirectResponse
    {
        $service->createDepartment($request->validated());

        return redirect()->route('admin.departments.index')->with('status', 'Département créé.');
    }

    public function edit(Department $department): View
    {
        return view('admin.departments.create', [
            'department' => $department,
            'values' => [
                'name' => $department->name,
                'code' => $department->code,
                'head_id' => $department->head_id,
            ],
            'action' => route('admin.departments.update', $department),
            'method' => 'PUT',
            'heads' => $this->candidateHeads($department),
        ]);
    }

    public function update(SaveDepartmentRequest $request, Department $department, ReferentialService $service): RedirectResponse
    {
        $service->updateDepartment($department, $request->validated());

        return redirect()->route('admin.departments.index')->with('status', 'Département modifié.');
    }

    public function status(Request $request, Department $department, ReferentialService $service): RedirectResponse
    {
        $request->validate(['is_active' => ['required', 'boolean']]);

        $active = $request->boolean('is_active');
        $service->setDepartmentActive($department, $active);

        return redirect()->route('admin.departments.index')->with('status', $active ? 'Département réactivé.' : 'Département désactivé.');
    }

    /**
     * Comptes pouvant être désignés chef : [identifiant => libellé].
     */
    private function candidateHeads(Department $department): array
    {
        return User::query()
            ->where('is_active', true)
            ->where('department_id', $department->id)
            ->whereHas('roles', fn ($query) => $query->where('roles.name', RoleName::DepartmentHead->value))
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (User $user) => [$user->id => $user->name.' '.$user->first_name])
            ->all();
    }
}
