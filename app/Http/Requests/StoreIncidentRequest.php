<?php

namespace App\Http\Requests;

use App\Enums\IncidentSeverity;
use App\Enums\IncidentType;
use App\Enums\RoleName;
use App\Models\Equipment;
use App\Models\Incident;
use App\Services\Auth\AccessScope;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Incident::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $equipmentId = Rule::exists('equipment', 'id');
        $equipmentCode = Rule::exists('equipment', 'inventory_code');
        $user = $this->user();

        if ($user !== null
            && ! $user->hasRole(RoleName::TechnicalAdmin)
            && ($user->hasRole(RoleName::DepartmentHead) || $user->hasRole(RoleName::LaboratoryHead))) {
            $laboratoryIds = app(AccessScope::class)->laboratoryIds($user);
            $withinScope = fn (Builder $query) => $query->whereIn('laboratory_id', $laboratoryIds);
            $equipmentId->where($withinScope);
            $equipmentCode->where($withinScope);
        }

        return [
            'equipment_id' => ['required_without:equipment_code', 'nullable', 'integer', $equipmentId],
            'equipment_code' => ['required_without:equipment_id', 'nullable', 'string', $equipmentCode],
            'severity' => ['sometimes', 'required', Rule::enum(IncidentSeverity::class)],
            'pictures' => ['nullable', 'array', 'max:5'],
            'pictures.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'type' => ['required', Rule::enum(IncidentType::class)],
            'occurred_on' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['required', 'string', 'min:20', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'equipment_id.exists' => 'Ce matériel est introuvable ou hors de votre périmètre.',
            'equipment_code.exists' => 'Aucun matériel correspondant à ce code n’est accessible.',
            'description.min' => 'Décrivez le problème en au moins vingt caractères.',
            'pictures.*.mimes' => 'Les pièces jointes doivent être des images JPG, PNG ou WebP.',
            'pictures.*.max' => 'Chaque image doit peser 4 Mo au maximum.',
            'occurred_on.before_or_equal' => 'La date du constat ne peut pas être dans le futur.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'equipment_id' => 'matériel',
            'equipment_code' => 'code d’inventaire',
            'severity' => 'gravité',
            'pictures' => 'pièces jointes',
            'type' => 'type d\'incident',
            'occurred_on' => 'date du constat',
            'description' => 'nature du problème',
        ];
    }

    public function equipment(): Equipment
    {
        if ($this->filled('equipment_id')) {
            return Equipment::query()->findOrFail($this->integer('equipment_id'));
        }

        return Equipment::query()->where('inventory_code', $this->string('equipment_code')->toString())->firstOrFail();
    }
}
