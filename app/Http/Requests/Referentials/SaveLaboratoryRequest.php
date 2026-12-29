<?php

namespace App\Http\Requests\Referentials;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveLaboratoryRequest extends FormRequest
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
        $laboratory = $this->route('laboratory');

        return [
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'min:2', 'max:20', Rule::unique('laboratories', 'code')->ignore($laboratory?->id)],
            'department_id' => ['required', 'integer', Rule::exists('departments', 'id')->where('is_active', true)],
            'location' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'user_ids' => ['nullable', 'array'],
            'user_ids.*' => ['integer', 'distinct', 'exists:users,id'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nom', 'code' => 'code', 'department_id' => 'département', 'location' => 'localisation', 'user_ids' => 'chefs de laboratoire'];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $laboratory = $this->route('laboratory');

            if ($laboratory !== null && (int) $laboratory->department_id !== (int) $this->input('department_id')) {
                $validator->errors()->add('department_id', 'Un laboratoire ne peut pas changer de département.');

                return;
            }

            $ids = array_map('intval', (array) $this->input('user_ids', []));

            $invalid = User::whereIn('id', $ids)->get()->contains(
                fn (User $user) => ! $user->is_active
                    || ! $user->hasRole(RoleName::LaboratoryHead)
                    || (int) $user->department_id !== (int) $this->input('department_id'),
            );

            if ($invalid) {
                $validator->errors()->add('user_ids', 'Les chefs doivent être des comptes actifs, chefs de laboratoire, du même département.');
            }
        });
    }
}
