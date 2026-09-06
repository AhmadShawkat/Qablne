<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSheetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'visibility' => ['sometimes', 'string', 'in:public,private'],
        ];
    }

    public function messages(): array
    {
        $model = trans('models.sheet');

        return [
            'title.required' => trans('sheets.validation.title_required', ['model' => $model]),
            'title.max' => trans('sheets.validation.title_max', ['model' => $model]),
            'description.max' => trans('sheets.validation.description_max', ['model' => $model]),
            'visibility.in' => trans('sheets.validation.visibility_in', ['model' => $model]),
        ];
    }
}
