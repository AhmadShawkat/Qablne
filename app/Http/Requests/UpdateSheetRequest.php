<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSheetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'visibility' => ['sometimes', 'string', 'in:public,private'],
            'group_id' => ['sometimes', 'nullable', 'integer', 'exists:groups,id'],
        ];
    }

    public function messages(): array
    {
        $model = trans('models.sheet');

        return [
            'title.max' => trans('sheets.validation.title_max', ['model' => $model]),
            'description.max' => trans('sheets.validation.description_max', ['model' => $model]),
            'visibility.in' => trans('sheets.validation.visibility_in', ['model' => $model]),
            'group_id.integer' => trans('sheets.validation.group_id_integer', ['model' => $model]),
            'group_id.exists' => trans('sheets.validation.group_id_exists', ['model' => $model]),
        ];
    }
}
