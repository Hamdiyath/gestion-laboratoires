<?php

namespace App\Http\Requests;

use App\Enums\InventoryKind;
use App\Models\Equipment;
use App\Models\Laboratory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Adding and editing a durable equipment. The Excel import validates its rows with the same field rules.
 */
class EquipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $equipment = $this->route('equipment');

        return $equipment instanceof Equipment
            ? $this->user()->can('update', $equipment)
            : $this->user()->can('create', Equipment::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $equipment = $this->route('equipment');

        return [
            'laboratory_id' => [
                'required',
                'integer',
                Rule::exists('laboratories', 'id')->where(
                    fn (Builder $query) => $query->whereIn('id', Laboratory::query()->manageableBy($this->user())->select('id')),
                ),
            ],
            ...self::fieldRules($equipment instanceof Equipment ? $equipment : null),
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_photo' => ['boolean'],
        ];
    }

    /**
     * @return array<string, array<mixed>>
     */
    public static function fieldRules(?Equipment $ignore = null): array
    {
        return [
            'inventory_code' => ['required', 'string', 'max:50', Rule::unique('equipment', 'inventory_code')->ignore($ignore)],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'manufacturer' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'manufacture_year' => ['nullable', 'integer', 'between:1900,'.now()->year],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'specifications' => ['nullable', 'string', 'max:5000'],
            'educational_use' => ['nullable', 'string', 'max:5000'],
            'location' => ['nullable', 'string', 'max:255'],
            'acquired_on' => ['nullable', 'date', 'before_or_equal:today'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'laboratory_id.exists' => 'Vous ne pouvez pas gérer l\'inventaire de ce laboratoire.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'laboratory_id' => 'laboratoire',
            'photo' => 'photo',
            ...array_map(mb_strtolower(...), InventoryKind::Equipment->columns()),
        ];
    }

    /**
     * The validated fields that belong on the equipment itself.
     *
     * @return array<string, mixed>
     */
    public function equipmentData(): array
    {
        return $this->safe()->except(['photo', 'remove_photo']);
    }
}
