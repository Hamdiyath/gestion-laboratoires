<?php

namespace App\Http\Controllers\Referentials;

use App\Http\Controllers\Controller;
use App\Http\Requests\Referentials\SaveClasseRequest;
use App\Models\Classe;
use App\Models\Filiere;
use App\Services\Referentials\ReferentialService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ClasseController extends Controller
{
    use FiltersReferentials;

    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);

        $items = $this->applyFilters(Classe::query()->with('filiere'), $filters)
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.classes.index', ['items' => $items, 'filters' => $filters]);
    }

    public function create(): View
    {
        return view('admin.classes.create', [
            'action' => route('admin.classes.store'),
            'method' => 'POST',
        ] + $this->options());
    }

    public function store(SaveClasseRequest $request, ReferentialService $service): RedirectResponse
    {
        $service->createClasse($request->validated());

        return redirect()->route('admin.classes.index')->with('status', 'Classe créée.');
    }

    public function edit(Classe $classe): View
    {
        return view('admin.classes.create', [
            'classe' => $classe,
            'values' => [
                'name' => $classe->name,
                'code' => $classe->code,
                'filiere_id' => $classe->filiere_id,
                'level' => $classe->level,
            ],
            'action' => route('admin.classes.update', $classe),
            'method' => 'PUT',
        ] + $this->options());
    }

    public function update(SaveClasseRequest $request, Classe $classe, ReferentialService $service): RedirectResponse
    {
        $service->updateClasse($classe, $request->validated());

        return redirect()->route('admin.classes.index')->with('status', 'Classe modifiée.');
    }

    public function status(Request $request, Classe $classe, ReferentialService $service): RedirectResponse
    {
        $request->validate(['is_active' => ['required', 'boolean']]);

        $active = $request->boolean('is_active');
        $service->setClasseActive($classe, $active);

        return redirect()->route('admin.classes.index')->with('status', $active ? 'Classe réactivée.' : 'Classe désactivée.');
    }

    private function options(): array
    {
        return [
            'filieres' => Filiere::where('is_active', true)->orderBy('name')->pluck('name', 'id')->all(),
        ];
    }
}
