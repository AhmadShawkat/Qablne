<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReorderSheetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.question_id' => ['required', 'integer', 'distinct', 'exists:questions,id'],
            'items.*.position' => ['required', 'integer', 'min:1', 'distinct'],
        ];
    }

    public function messages(): array
    {
        $model = trans('models.sheet');

        return [
            'items.required' => trans('sheets.validation.items_required', ['model' => $model]),
            'items.array' => trans('sheets.validation.items_array', ['model' => $model]),
            'items.*.question_id.required' => trans('sheets.validation.question_id_required', ['model' => $model]),
            'items.*.question_id.distinct' => trans('sheets.validation.items_question_distinct', ['model' => $model]),
            'items.*.question_id.exists' => trans('sheets.validation.question_id_exists', ['model' => $model]),
            'items.*.position.required' => trans('sheets.validation.position_required', ['model' => $model]),
            'items.*.position.distinct' => trans('sheets.validation.items_position_distinct', ['model' => $model]),
            'items.*.position.min' => trans('sheets.validation.position_min', ['model' => $model]),
        ];
    }
}
