<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConsumableRequest;
use App\Http\Requests\FilterConsumablesRequest;
use App\Models\Consumable;
use App\Models\Laboratory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ConsumableController extends Controller
{
    public function index(FilterConsumablesRequest $request): View
    {
        $user = $request->user();

        return view('consumables.index', [
            'consumables' => Consumable::query()
                ->visibleTo($user)
                ->filter($request->filters())
                ->with('laboratory')
                ->orderBy('name')
                ->orderBy('id')
                ->paginate(20)
                ->withQueryString(),
            'filters' => $request->filters(),
            'categories' => Consumable::query()->visibleTo($user)->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
            'laboratories' => Laboratory::query()->visibleTo($user)->orderBy('name')->get(),
            'lowStockCount' => Consumable::query()->visibleTo($user)->lowStock()->count(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Consumable::class);

        return view('consumables.create', $this->formData($request, new Consumable));
    }

    public function store(ConsumableRequest $request): RedirectResponse
    {
        Consumable::create($request->validated());

        return redirect()
            ->route('consumables.index')
            ->with('status', 'Consommable ajouté à l\'inventaire.');
    }

    public function edit(Request $request, Consumable $consumable): View
    {
        Gate::authorize('update', $consumable);

        return view('consumables.edit', $this->formData($request, $consumable));
    }

    public function update(ConsumableRequest $request, Consumable $consumable): RedirectResponse
    {
        $consumable->update($request->validated());

        return redirect()
            ->route('consumables.index')
            ->with('status', 'Consommable mis à jour.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Request $request, Consumable $consumable): array
    {
        return [
            'consumable' => $consumable,
            'laboratories' => Laboratory::query()->manageableBy($request->user())->orderBy('name')->get(),
            'categories' => Consumable::query()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
        ];
    }
}
