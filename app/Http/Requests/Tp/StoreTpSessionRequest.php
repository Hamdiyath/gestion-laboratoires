<?php

namespace App\Http\Requests\Tp;

use Illuminate\Foundation\Http\FormRequest;

class StoreTpSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'objective' => ['required', 'string', 'max:2000'],
            'laboratory_id' => ['required', 'integer'],
            'classe_id' => ['required', 'integer'],
            'expected_students' => ['required', 'integer', 'min:0', 'max:1000'],
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Ce champ est obligatoire.',
            'end_time.after' => 'L’heure de fin doit suivre l’heure de début.',
        ];
    }
}
