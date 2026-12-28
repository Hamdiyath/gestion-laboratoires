<?php

namespace App\Http\Requests\Accounts;

use App\Enums\RoleName;
use App\Models\Classe;
use App\Models\Filiere;
use App\Models\Laboratory;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Le contrôle du rôle est fait par le middleware des routes.
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'first_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', 'distinct', Rule::enum(RoleName::class)],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')->where('is_active', true)],
            'laboratory_ids' => ['nullable', 'array'],
            'laboratory_ids.*' => ['integer', 'distinct', Rule::exists('laboratories', 'id')->where('is_active', true)],
            'filiere_ids' => ['nullable', 'array'],
            'filiere_ids.*' => ['integer', 'distinct', Rule::exists('filieres', 'id')->where('is_active', true)],
            'classe_ids' => ['nullable', 'array'],
            'classe_ids.*' => ['integer', 'distinct', Rule::exists('classes', 'id')->where('is_active', true)],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $this->checkEmail($validator);

            if ($validator->errors()->isEmpty()) {
                $this->checkAssignments($validator);
            }
        });
    }

    private function checkEmail(Validator $validator): void
    {
        if ($validator->errors()->has('email')) {
            return;
        }

        $user = $this->route('user');

        $taken = User::query()
            ->whereRaw('lower(email) = ?', [mb_strtolower((string) $this->input('email'))])
            ->when($user instanceof User, fn ($query) => $query->where('id', '!=', $user->id))
            ->exists();

        if ($taken) {
            $validator->errors()->add('email', 'Cette adresse e-mail est déjà utilisée par un autre compte.');
        }
    }

    private function checkAssignments(Validator $validator): void
    {
        $roles = (array) $this->input('roles', []);
        $departmentId = $this->filled('department_id') ? (int) $this->input('department_id') : null;
        $laboratoryIds = array_map('intval', (array) $this->input('laboratory_ids', []));
        $filiereIds = array_map('intval', (array) $this->input('filiere_ids', []));
        $classeIds = array_map('intval', (array) $this->input('classe_ids', []));

        $businessRoles = array_diff($roles, [RoleName::TechnicalAdmin->value]);
        $isLaboratoryHead = in_array(RoleName::LaboratoryHead->value, $roles, true);
        $hasScopeRole = in_array(RoleName::Teacher->value, $roles, true)
            || in_array(RoleName::ClassHead->value, $roles, true);

        $errors = $validator->errors();

        if ($businessRoles === [] && $departmentId !== null) {
            $errors->add('department_id', 'Un administrateur technique seul n\'est rattaché à aucun département.');
        }

        if ($businessRoles !== [] && $departmentId === null) {
            $errors->add('department_id', 'Le département est obligatoire pour ce rôle.');
        }

        if ($isLaboratoryHead && $laboratoryIds === []) {
            $errors->add('laboratory_ids', 'Un chef de laboratoire doit avoir au moins un laboratoire.');
        }

        if (! $isLaboratoryHead && $laboratoryIds !== []) {
            $errors->add('laboratory_ids', 'Les laboratoires ne s\'appliquent qu\'au rôle de chef de laboratoire.');
        }

        if ($hasScopeRole && $filiereIds === [] && $classeIds === []) {
            $errors->add('filiere_ids', 'Choisissez au moins une filière ou une classe.');
        }

        if (! $hasScopeRole && ($filiereIds !== [] || $classeIds !== [])) {
            $errors->add('filiere_ids', 'Les filières et les classes ne s\'appliquent qu\'aux rôles de professeur et de responsable de filière ou de classe.');
        }

        if ($departmentId === null) {
            return;
        }

        if ($laboratoryIds !== [] && Laboratory::whereIn('id', $laboratoryIds)->where('department_id', '!=', $departmentId)->exists()) {
            $errors->add('laboratory_ids', 'Les laboratoires doivent appartenir au département du compte.');
        }

        if ($filiereIds !== [] && Filiere::whereIn('id', $filiereIds)->where('department_id', '!=', $departmentId)->exists()) {
            $errors->add('filiere_ids', 'Les filières doivent appartenir au département du compte.');
        }

        if ($classeIds !== [] && Classe::whereIn('id', $classeIds)
            ->whereHas('filiere', fn ($query) => $query->where('department_id', '!=', $departmentId))
            ->exists()) {
            $errors->add('classe_ids', 'Les classes doivent appartenir au département du compte.');
        }
    }
}
