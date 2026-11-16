<?php

namespace App\Http\Requests;

use App\Enums\InventoryKind;
use App\Models\Consumable;
use App\Models\Laboratory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Adding and editing a consumable. The Excel import validates its rows with the same field rules.
 */
class ConsumableRequest extends FormRequest
{
    public function authorize(): bool
    {
        $consumable = $this->route('consumable');

        return $consumable instanceof Consumable
            ? $this->user()->can('update', $consumable)
            : $this->user()->can('create', Consumable::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'laboratory_id' => [
                'required',
                'integer',
                Rule::exists('laboratories', 'id')->where(
                    fn (Builder $query) => $query->whereIn('id', Laboratory::query()->manageableBy($this->user())->select('id')),
                ),
            ],
            ...self::fieldRules(),
        ];
    }

    /**
     * @return array<string, array<mixed>>
     */
    public static function fieldRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'quantity' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'unit' => ['required', 'string', 'max:20'],
            'alert_threshold' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'expires_on' => ['nullable', 'date'],
            'location' => ['nullable', 'string', 'max:255'],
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
            ...array_map(mb_strtolower(...), InventoryKind::Consumables->columns()),
        ];
    }
}
