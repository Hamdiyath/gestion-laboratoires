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

    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);

        $items = $this->applyFilters(Laboratory::query()->with(['department', 'users.roles']), $filters)
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.laboratories.index', ['items' => $items, 'filters' => $filters]);
    }

    public function create(): View
    {
        return view('admin.laboratories.create', [
            'action' => route('admin.laboratories.store'),
            'method' => 'POST',
        ] + $this->options());
    }

    public function store(SaveLaboratoryRequest $request, LaboratoryService $service): RedirectResponse
    {
        $service->create($request->validated());

        return redirect()->route('admin.laboratories.index')->with('status', 'Laboratoire créé.');
    }

    public function edit(Laboratory $laboratory, LaboratoryService $service): View
    {
        return view('admin.laboratories.create', [
            'values' => [
                'name' => $laboratory->name,
                'code' => $laboratory->code,
                'department_id' => $laboratory->department_id,
                'location' => $laboratory->location,
                'description' => $laboratory->description,
                'user_ids' => $service->headIds($laboratory),
            ],
            'action' => route('admin.laboratories.update', $laboratory),
            'method' => 'PUT',
        ] + $this->options());
    }

    public function update(SaveLaboratoryRequest $request, Laboratory $laboratory, LaboratoryService $service): RedirectResponse
    {
        $service->update($laboratory, $request->validated());

        return redirect()->route('admin.laboratories.index')->with('status', 'Laboratoire modifié.');
    }

    public function status(Request $request, Laboratory $laboratory, LaboratoryService $service): RedirectResponse
    {
        $request->validate(['is_active' => ['required', 'boolean']]);

        $active = $request->boolean('is_active');
        $service->setActive($laboratory, $active);

        return redirect()->route('admin.laboratories.index')->with('status', $active ? 'Laboratoire réactivé.' : 'Laboratoire désactivé.');
    }

    private function options(): array
    {
        return [
            'departments' => Department::where('is_active', true)->orderBy('name')->pluck('name', 'id')->all(),
            'heads' => User::query()
                ->where('is_active', true)
                ->whereHas('roles', fn ($query) => $query->where('roles.name', RoleName::LaboratoryHead->value))
                ->orderBy('name')
                ->get()
                ->mapWithKeys(fn (User $user) => [$user->id => $user->name.' '.$user->first_name])
                ->all(),
        ];
    }
}
