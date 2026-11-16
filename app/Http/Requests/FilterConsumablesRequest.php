<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Filters of the consumables list, reused by its Excel export.
 */
class FilterConsumablesRequest extends FormRequest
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
            'category' => ['nullable', 'string', 'max:100'],
            'laboratory_id' => ['nullable', 'integer'],
            'low_stock' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array{search?: string, category?: string, laboratory_id?: int|string, low_stock?: bool}
     */
    public function filters(): array
    {
        $filters = array_filter($this->validated(), fn (mixed $value): bool => $value !== null && $value !== '');

        if (isset($filters['low_stock'])) {
            $filters['low_stock'] = $this->boolean('low_stock');
        }

        return array_filter($filters, fn (mixed $value): bool => $value !== false);
    }
}
