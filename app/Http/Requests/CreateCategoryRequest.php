<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255|unique:categories,name',
        ];
    }

    public function messages(): array
    {
        $model = trans('models.category');

        return [
            'name.required' => trans('messages.validation.name_required', ['model' => $model]),
            'name.string'   => trans('messages.validation.name_string', ['model' => $model]),
            'name.max'      => trans('messages.validation.name_max', ['model' => $model]),
            'name.unique'   => trans('messages.validation.name_unique', ['model' => $model]),
        ];
    }
}
