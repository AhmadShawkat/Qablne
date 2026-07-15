<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CreateTagRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255|unique:tags,name',
        ];
    }

    public function messages(): array
    {
        $model = trans('models.tags');

        return [
            'name.required' => trans('messages.validation.name_required', ['model' => $model]),
            'name.string'   => trans('messages.validation.name_string', ['model' => $model]),
            'name.max'      => trans('messages.validation.name_max', ['model' => $model]),
            'name.unique'   => trans('messages.validation.name_unique', ['model' => $model]),
        ];
    }
}
