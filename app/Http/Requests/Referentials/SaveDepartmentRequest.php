<?php

namespace App\Http\Requests\Referentials;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveDepartmentRequest extends FormRequest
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
        $department = $this->route('department');

        return [
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'min:2', 'max:10', Rule::unique('departments', 'code')->ignore($department?->id)],
            'head_id' => ['nullable', 'integer'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nom', 'code' => 'code', 'head_id' => 'chef de département'];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty() || ! $this->filled('head_id')) {
                return;
            }

            $department = $this->route('department');

            if ($department === null) {
                $validator->errors()->add('head_id', 'Créez d\'abord le département, puis désignez son chef.');

                return;
            }

            $head = User::find($this->input('head_id'));

            $valid = $head !== null
                && $head->is_active
                && $head->hasRole(RoleName::DepartmentHead)
                && (int) $head->department_id === (int) $department->id;

            if (! $valid) {
                $validator->errors()->add('head_id', 'Le chef doit être un compte actif ayant le rôle de chef de département et rattaché à ce département.');
            }
        });
    }
}
