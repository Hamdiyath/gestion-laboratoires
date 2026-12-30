<?php

namespace App\Http\Requests\Referentials;

use App\Enums\RoleName;
use App\Models\User;
use App\Services\Referentials\LaboratoryService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Contrôle des droits puis des champs d'un laboratoire. */
class SaveLaboratoryRequest extends FormRequest
{
    /** Droits : 404 hors périmètre, 403 si la création n'est pas permise. */
    public function authorize(): bool
    {
        $service = app(LaboratoryService::class);
        $laboratory = $this->route('laboratory');

        if ($laboratory === null) {
            return $service->canCreate($this->user());
        }

        $service->ensureVisible($this->user(), $laboratory);

        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => mb_strtoupper(trim($this->input('code')))]);
        }
    }

    /** Gestion complète : tous les champs ; sinon localisation et description seulement. */
    public function full(): bool
    {
        $laboratory = $this->route('laboratory');

        return $laboratory === null || app(LaboratoryService::class)->canManage($this->user(), $laboratory);
    }

    public function rules(): array
    {
        $rules = [
            'location' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];

        if (! $this->full()) {
            return $rules;
        }

        return $rules + [
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'min:2', 'max:20', Rule::unique('laboratories', 'code')->ignore($this->route('laboratory')?->id)],
            'department_id' => ['required', 'integer', Rule::exists('departments', 'id')->where('is_active', true)],
            'user_ids' => ['nullable', 'array'],
            'user_ids.*' => ['integer', 'distinct', 'exists:users,id'],
        ];
    }

    public function attributes(): array
    {
        return ['user_ids' => 'chefs de laboratoire', 'location' => 'localisation'];
    }

    /** Cohérence entre département, laboratoire et chefs. */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty() || ! $this->full()) {
                return;
            }

            $departmentId = (int) $this->input('department_id');
            $laboratory = $this->route('laboratory');

            if ($laboratory !== null && (int) $laboratory->department_id !== $departmentId) {
                $validator->errors()->add('department_id', 'Un laboratoire ne peut pas changer de département.');

                return;
            }

            if (! $this->user()->hasRole(RoleName::TechnicalAdmin) && (int) $this->user()->department_id !== $departmentId) {
                $validator->errors()->add('department_id', 'Vous ne gérez que les laboratoires de votre département.');

                return;
            }

            $invalid = User::whereIn('id', (array) $this->input('user_ids', []))->get()->contains(
                fn (User $user) => ! $user->is_active
                    || ! $user->hasRole(RoleName::LaboratoryHead)
                    || (int) $user->department_id !== $departmentId,
            );

            if ($invalid) {
                $validator->errors()->add('user_ids', 'Choisissez des chefs de laboratoire actifs de ce département.');
            }
        });
    }
}
