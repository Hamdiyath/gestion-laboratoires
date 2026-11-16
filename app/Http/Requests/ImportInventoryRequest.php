<?php

namespace App\Http\Requests;

use App\Enums\InventoryKind;
use App\Models\Laboratory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ImportInventoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Same right as adding items by hand; the laboratory is checked below.
        return $this->user()->managesInventory();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::enum(InventoryKind::class)],
            'laboratory_id' => [
                'required',
                'integer',
                Rule::exists('laboratories', 'id')->where(
                    fn (Builder $query) => $query->whereIn('id', Laboratory::query()->manageableBy($this->user())->select('id')),
                ),
            ],
            // The content itself is checked when the file is read: anything that is not a real workbook is refused.
            'file' => ['required', 'file', 'extensions:xlsx', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'laboratory_id.exists' => 'Vous ne pouvez pas gérer l\'inventaire de ce laboratoire.',
            'file.extensions' => 'Le fichier doit être un classeur Excel (.xlsx).',
            'file.max' => 'Le fichier ne doit pas dépasser 10 Mo.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kind' => 'type d\'inventaire',
            'laboratory_id' => 'laboratoire',
            'file' => 'fichier',
        ];
    }

    public function kind(): InventoryKind
    {
        return $this->enum('kind', InventoryKind::class);
    }

    public function laboratory(): Laboratory
    {
        return Laboratory::query()->findOrFail($this->integer('laboratory_id'));
    }
}
