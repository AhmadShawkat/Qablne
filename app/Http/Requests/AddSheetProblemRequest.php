<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddSheetProblemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'question_id' => ['required', 'integer', 'exists:questions,id'],
            'position' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        $model = trans('models.sheet');

        return [
            'question_id.required' => trans('sheets.validation.question_id_required', ['model' => $model]),
            'question_id.integer' => trans('sheets.validation.question_id_integer', ['model' => $model]),
            'question_id.exists' => trans('sheets.validation.question_id_exists', ['model' => $model]),
            'position.integer' => trans('sheets.validation.position_integer', ['model' => $model]),
            'position.min' => trans('sheets.validation.position_min', ['model' => $model]),
        ];
    }
}
