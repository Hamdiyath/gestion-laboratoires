<?php

namespace App\Http\Controllers\Referentials;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Http\Requests\Referentials\SaveFiliereRequest;
use App\Models\Department;
use App\Models\Filiere;
use App\Models\User;
use App\Services\Referentials\ReferentialService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FiliereController extends Controller
{
    use FiltersReferentials;

    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);

        $items = $this->applyFilters(Filiere::query()->with('department'), $filters)
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.filieres.index', ['items' => $items, 'filters' => $filters]);
    }

    public function create(): View
    {
        return view('admin.filieres.create', [
            'action' => route('admin.filieres.store'),
            'method' => 'POST',
        ] + $this->options());
    }

    public function store(SaveFiliereRequest $request, ReferentialService $service): RedirectResponse
    {
        $service->createFiliere($request->validated());

        return redirect()->route('admin.filieres.index')->with('status', 'Filière créée.');
    }

    public function edit(Filiere $filiere, ReferentialService $service): View
    {
        return view('admin.filieres.create', [
            'filiere' => $filiere,
            'values' => [
                'name' => $filiere->name,
                'code' => $filiere->code,
                'department_id' => $filiere->department_id,
                'responsible_ids' => $service->responsibleIds($filiere),
            ],
            'action' => route('admin.filieres.update', $filiere),
            'method' => 'PUT',
        ] + $this->options());
    }

    public function update(SaveFiliereRequest $request, Filiere $filiere, ReferentialService $service): RedirectResponse
    {
        $service->updateFiliere($filiere, $request->validated());

        return redirect()->route('admin.filieres.index')->with('status', 'Filière modifiée.');
    }

    public function status(Request $request, Filiere $filiere, ReferentialService $service): RedirectResponse
    {
        $request->validate(['is_active' => ['required', 'boolean']]);

        $active = $request->boolean('is_active');
        $service->setFiliereActive($filiere, $active);

        return redirect()->route('admin.filieres.index')->with('status', $active ? 'Filière réactivée.' : 'Filière désactivée.');
    }

    private function options(): array
    {
        return [
            'departments' => Department::where('is_active', true)->orderBy('name')->pluck('name', 'id')->all(),
            'responsibles' => User::query()
                ->where('is_active', true)
                ->whereHas('roles', fn ($query) => $query->where('roles.name', RoleName::ClassHead->value))
                ->orderBy('name')
                ->get()
                ->mapWithKeys(fn (User $user) => [$user->id => $user->name.' '.$user->first_name])
                ->all(),
        ];
    }
}
