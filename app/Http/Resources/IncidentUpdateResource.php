<?php

namespace App\Http\Resources;

use App\Models\IncidentUpdate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin IncidentUpdate
 */
class IncidentUpdateResource extends JsonResource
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
            'from_status' => $this->from_status?->value,
            'to_status' => $this->to_status?->value,
            'comment' => $this->comment,
            'author' => $this->whenLoaded('author', fn () => [
                'id' => $this->author->id,
                'name' => trim($this->author->first_name.' '.$this->author->name),
            ]),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
