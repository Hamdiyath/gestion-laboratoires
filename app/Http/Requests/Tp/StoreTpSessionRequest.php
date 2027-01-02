<?php

namespace App\Http\Requests\Tp;

use App\Models\Consumable;
use App\Models\TpSession;
use App\Services\Tp\PlannableResources;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Validator;

class StoreTpSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'objective' => ['required', 'string', 'max:2000'],
            'laboratory_id' => ['required', 'integer'],
            'classe_id' => ['required', 'integer'],
            'expected_students' => ['required', 'integer', 'min:0', 'max:1000'],
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'planned_equipment' => ['nullable', 'array'],
            'planned_equipment.*' => ['integer', 'distinct'],
            'planned_consumables' => ['nullable', 'array'],
            'planned_consumables.*' => ['nullable', 'numeric', 'min:0', 'max:999999'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $laboratory = (int) $this->input('laboratory_id');
            $equipment = $this->plannedEquipment();
            $consumables = $this->plannedConsumables();

            // BF-INC-08 : un matériel hors service ou avec un incident non résolu ne se planifie pas.
            if ($equipment !== [] && PlannableResources::equipment([$laboratory])->whereKey($equipment)->count() !== count($equipment)) {
                $validator->errors()->add('planned_equipment', 'Un matériel choisi n’est pas disponible dans ce laboratoire.');
            }

            if ($consumables !== [] && Consumable::where('laboratory_id', $laboratory)->whereKey(array_keys($consumables))->count() !== count($consumables)) {
                $validator->errors()->add('planned_consumables', 'Un consommable choisi n’appartient pas à ce laboratoire.');
            }
        });
    }

    /** @return list<int> */
    public function plannedEquipment(): array
    {
        return array_map('intval', array_values((array) $this->input('planned_equipment', [])));
    }

    /** @return array<int, float> quantité prévue par consommable */
    public function plannedConsumables(): array
    {
        return array_map('floatval', array_filter((array) $this->input('planned_consumables', []), fn ($quantity) => (float) $quantity > 0));
    }

    /** Les champs de la séance seule, sans les ressources prévues. */
    public function sessionData(): array
    {
        return Arr::except($this->validated(), ['planned_equipment', 'planned_consumables']);
    }

    public function syncPlanned(TpSession $session): void
    {
        $session->plannedEquipment()->sync($this->plannedEquipment());
        $session->plannedConsumables()->sync(array_map(fn ($quantity) => ['quantity' => $quantity], $this->plannedConsumables()));
    }

    public function messages(): array
    {
        return [
            'required' => 'Ce champ est obligatoire.',
            'end_time.after' => 'L’heure de fin doit suivre l’heure de début.',
        ];
    }
}
