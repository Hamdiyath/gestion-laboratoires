<?php

namespace App\Http\Requests;

use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterIncidentsRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(IncidentStatus::class)],
            'type' => ['nullable', Rule::enum(IncidentType::class)],
            'severity' => ['nullable', Rule::enum(IncidentSeverity::class)],
            'laboratory_id' => ['nullable', 'integer'],
            'equipment_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'search' => 'recherche',
            'status' => 'statut',
            'type' => 'type',
            'laboratory_id' => 'laboratoire',
            'from' => 'date de début',
            'to' => 'date de fin',
        ];
    }

    /**
     * @return array{search?: string, status?: string, type?: string, laboratory_id?: int, from?: string, to?: string}
     */
    public function filters(): array
    {
        return array_filter($this->safe()->except('per_page'), fn (mixed $value): bool => $value !== null && $value !== '');
    }
}
