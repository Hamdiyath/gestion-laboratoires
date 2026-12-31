<?php

namespace App\Http\Resources;

use App\Models\Incident;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Incident
 */
class IncidentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'severity' => $this->severity->value,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'occurred_on' => $this->occurred_on->toDateString(),
            'description' => $this->description,
            'resolution' => $this->resolution,
            'equipment_outcome' => $this->equipment_outcome?->value,
            'resolved_at' => $this->resolved_at?->toIso8601String(),
            'reopened_at' => $this->reopened_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
            'equipment' => $this->whenLoaded('equipment', fn () => [
                'id' => $this->equipment->id,
                'inventory_code' => $this->equipment->inventory_code,
                'name' => $this->equipment->name,
                'status' => $this->equipment->status,
            ]),
            'laboratory' => $this->whenLoaded('laboratory', fn () => [
                'id' => $this->laboratory->id,
                'code' => $this->laboratory->code,
                'name' => $this->laboratory->name,
            ]),
            'reporter' => $this->whenLoaded('reporter', fn () => [
                'id' => $this->reporter->id,
                'name' => trim($this->reporter->first_name.' '.$this->reporter->name),
            ]),
            'resolved_by' => $this->whenLoaded('resolver', fn () => $this->resolver === null ? null : [
                'id' => $this->resolver->id,
                'name' => trim($this->resolver->first_name.' '.$this->resolver->name),
            ]),
            'updates' => IncidentUpdateResource::collection($this->whenLoaded('updates')),
        ];
    }
}
