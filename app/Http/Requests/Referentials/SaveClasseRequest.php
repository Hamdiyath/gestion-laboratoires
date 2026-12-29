<?php

namespace App\Http\Requests\Referentials;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveClasseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => mb_strtoupper(trim($this->input('code')))]);
        }
    }

    public function rules(): array
    {
        $classe = $this->route('classe');

        return [
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'min:2', 'max:20', Rule::unique('classes', 'code')->ignore($classe?->id)],
            'filiere_id' => ['required', 'integer', Rule::exists('filieres', 'id')->where('is_active', true)],
            'level' => ['required', 'string', 'max:50'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nom', 'code' => 'code', 'filiere_id' => 'filière', 'level' => 'niveau'];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $classe = $this->route('classe');

            if ($validator->errors()->isEmpty() && $classe !== null && (int) $classe->filiere_id !== (int) $this->input('filiere_id')) {
                $validator->errors()->add('filiere_id', 'Une classe ne peut pas changer de filière.');
            }
        });
    }
}
