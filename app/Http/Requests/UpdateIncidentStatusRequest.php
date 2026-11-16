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
 * One endpoint for every status change. The operation follows from the target status and,
 * for "in progress", from the current one: from "resolved" it is a refused closure.
 */
class UpdateIncidentStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return match ($this->operation()) {
            'start', 'resolve' => $this->user()->can('handle', $this->incident()),
            'close', 'reopen' => $this->user()->can('review', $this->incident()),
            // Unknown target status: let the validation answer with a clear message.
            null => true,
        };
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(IncidentStatus::class)->except([IncidentStatus::Open])],
            'resolution' => ['exclude_unless:status,resolved', 'required', 'string', 'max:2000'],
            'equipment_outcome' => [
                'exclude_unless:status,resolved',
                'required',
                Rule::enum(EquipmentStatus::class)->only(EquipmentStatus::resolutionOutcomes()),
            ],
            'comment' => [$this->operation() === 'reopen' ? 'required' : 'nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'comment.required' => 'Indiquez pourquoi la clôture est refusée.',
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

    /**
     * @return 'start'|'resolve'|'close'|'reopen'|null
     */
    public function operation(): ?string
    {
        return match (IncidentStatus::tryFrom((string) $this->input('status'))) {
            IncidentStatus::InProgress => $this->incident()->status === IncidentStatus::Resolved ? 'reopen' : 'start',
            IncidentStatus::Resolved => 'resolve',
            IncidentStatus::Closed => 'close',
            default => null,
        };
    }

    public function incident(): Incident
    {
        return $this->route('incident');
    }

    /**
     * Run the requested operation with the validated input.
     */
    public function perform(IncidentWorkflow $workflow): Incident
    {
        $comment = $this->validated('comment');

        return match ($this->operation()) {
            'start' => $workflow->start($this->incident(), $this->user(), $comment),
            'resolve' => $workflow->resolve(
                $this->incident(),
                $this->user(),
                $this->validated('resolution'),
                $this->enum('equipment_outcome', EquipmentStatus::class),
            ),
            'close' => $workflow->close($this->incident(), $this->user(), $comment),
            'reopen' => $workflow->reopen($this->incident(), $this->user(), $comment),
        };
    }
}
