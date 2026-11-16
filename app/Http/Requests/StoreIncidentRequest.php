<?php

namespace App\Http\Requests;

use App\Enums\IncidentType;
use App\Models\Equipment;
use App\Models\Incident;
use App\Models\Laboratory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Incident::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Equipment outside the user's laboratories is reported as not found, like a wrong id.
            'equipment_id' => [
                'required',
                'integer',
                Rule::exists('equipment', 'id')->where(
                    fn (Builder $query) => $query->whereIn('laboratory_id', Laboratory::query()->visibleTo($this->user())->select('id')),
                ),
            ],
            'type' => ['required', Rule::enum(IncidentType::class)],
            'occurred_on' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'equipment_id.exists' => 'Ce matériel est introuvable dans vos laboratoires.',
            'occurred_on.before_or_equal' => 'La date du constat ne peut pas être dans le futur.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'equipment_id' => 'matériel',
            'type' => 'type d\'incident',
            'occurred_on' => 'date du constat',
            'description' => 'nature du problème',
        ];
    }

    public function equipment(): Equipment
    {
        return Equipment::query()->findOrFail($this->integer('equipment_id'));
    }
}
