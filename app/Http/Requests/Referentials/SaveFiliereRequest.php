<?php

namespace App\Http\Requests\Referentials;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveFiliereRequest extends FormRequest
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
        $filiere = $this->route('filiere');

        return [
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'min:2', 'max:20', Rule::unique('filieres', 'code')->ignore($filiere?->id)],
            'department_id' => ['required', 'integer', Rule::exists('departments', 'id')->where('is_active', true)],
            'responsible_ids' => ['nullable', 'array'],
            'responsible_ids.*' => ['integer', 'distinct', 'exists:users,id'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nom', 'code' => 'code', 'department_id' => 'département', 'responsible_ids' => 'responsables'];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $filiere = $this->route('filiere');

            if ($filiere !== null && (int) $filiere->department_id !== (int) $this->input('department_id')) {
                $validator->errors()->add('department_id', 'Une filière ne peut pas changer de département.');

                return;
            }

            $ids = array_map('intval', (array) $this->input('responsible_ids', []));

            if ($ids === []) {
                return;
            }

            $invalid = User::whereIn('id', $ids)->get()->contains(
                fn (User $user) => ! $user->is_active
                    || ! $user->hasRole(RoleName::ClassHead)
                    || (int) $user->department_id !== (int) $this->input('department_id'),
            );

            if ($invalid) {
                $validator->errors()->add('responsible_ids', 'Les responsables doivent être des comptes actifs, responsables de filière ou de classe, rattachés au département de la filière.');
            }
        });
    }
}
