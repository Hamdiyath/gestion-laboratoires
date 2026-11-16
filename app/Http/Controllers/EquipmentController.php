<?php

namespace App\Http\Controllers;

use App\Enums\EquipmentStatus;
use App\Http\Requests\EquipmentRequest;
use App\Http\Requests\FilterEquipmentRequest;
use App\Models\Equipment;
use App\Models\Laboratory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class EquipmentController extends Controller
{
    public function index(FilterEquipmentRequest $request): View
    {
        $user = $request->user();

        return view('equipment.index', [
            'equipment' => Equipment::query()
                ->visibleTo($user)
                ->filter($request->filters())
                ->with('laboratory')
                ->orderBy('name')
                ->orderBy('id')
                ->paginate(20)
                ->withQueryString(),
            'filters' => $request->filters(),
            'categories' => Equipment::query()->visibleTo($user)->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
            'laboratories' => Laboratory::query()->visibleTo($user)->orderBy('name')->get(),
            'statuses' => EquipmentStatus::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Equipment::class);

        return view('equipment.create', $this->formData($request, new Equipment));
    }

    public function store(EquipmentRequest $request): RedirectResponse
    {
        $equipment = new Equipment($request->equipmentData());
        $this->savePhoto($equipment, $request);
        $equipment->save();

        return redirect()
            ->route('equipment.show', $equipment)
            ->with('status', 'Matériel ajouté à l\'inventaire.');
    }

    public function show(Request $request, Equipment $equipment): View
    {
        Gate::authorize('view', $equipment);

        $equipment->load('laboratory.department');

        return view('equipment.show', [
            'equipment' => $equipment,
            'incidents' => $equipment->incidents()->with('reporter')->latest('occurred_on')->latest('id')->limit(10)->get(),
            'canReportIncident' => $equipment->status !== EquipmentStatus::Retired && ! $equipment->hasActiveIncident(),
        ]);
    }

    public function edit(Request $request, Equipment $equipment): View
    {
        Gate::authorize('update', $equipment);

        return view('equipment.edit', $this->formData($request, $equipment));
    }

    public function update(EquipmentRequest $request, Equipment $equipment): RedirectResponse
    {
        $equipment->fill($request->equipmentData());
        $this->savePhoto($equipment, $request);
        $equipment->save();

        return redirect()
            ->route('equipment.show', $equipment)
            ->with('status', 'Fiche du matériel mise à jour.');
    }

    /**
     * Photos stay on the private disk and are served by EquipmentPhotoController,
     * so only people allowed to see the equipment can see its photo.
     */
    private function savePhoto(Equipment $equipment, EquipmentRequest $request): void
    {
        $replacesPhoto = $request->hasFile('photo') || $request->boolean('remove_photo');

        if ($replacesPhoto && $equipment->photo_path !== null) {
            Storage::disk('local')->delete($equipment->photo_path);
            $equipment->photo_path = null;
        }

        if ($request->hasFile('photo')) {
            $equipment->photo_path = $request->file('photo')->store('equipment-photos', 'local');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Request $request, Equipment $equipment): array
    {
        return [
            'equipment' => $equipment,
            'laboratories' => Laboratory::query()->manageableBy($request->user())->orderBy('name')->get(),
            'categories' => Equipment::query()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
        ];
    }
}
