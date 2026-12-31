<?php

namespace App\Http\Requests;

use App\Enums\EquipmentStatus;
use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Services\IncidentWorkflow;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * One endpoint for resolving or reopening an incident, based on its requested target status.
 */
class UpdateIncidentStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('handle', $this->incident());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(IncidentStatus::class)],
            'resolution' => ['exclude_unless:status,resolved', 'required', 'string', 'max:2000'],
            'equipment_outcome' => [
                'exclude_unless:status,resolved',
                'required',
                Rule::enum(EquipmentStatus::class)->only(EquipmentStatus::resolutionOutcomes()),
            ],
            'comment' => ['exclude_unless:status,unresolved', 'required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'comment.required' => 'Indiquez le motif de la réouverture.',
            'equipment_outcome.enum' => 'Le matériel ne peut finir qu\'en service ou réformé.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status' => 'statut',
            'resolution' => 'solution apportée',
            'equipment_outcome' => 'état final du matériel',
            'comment' => 'commentaire',
        ];
    }

    public function incident(): Incident
    {
        return $this->route('incident');
    }

    public function perform(IncidentWorkflow $workflow): Incident
    {
        return $this->enum('status', IncidentStatus::class) === IncidentStatus::Resolved
            ? $workflow->resolve($this->incident(), $this->user(), $this->validated('resolution'), $this->enum('equipment_outcome', EquipmentStatus::class))
            : $workflow->reopen($this->incident(), $this->user(), $this->validated('comment'));
    }
}
