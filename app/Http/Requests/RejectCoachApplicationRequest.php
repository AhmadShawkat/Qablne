<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RejectCoachApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'note' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        $model = trans('models.coach_application');

        return [
            'note.string' => trans('coaches.validation.application_note_string', ['model' => $model]),
            'note.max' => trans('coaches.validation.application_note_max', ['model' => $model]),
        ];
    }
}
