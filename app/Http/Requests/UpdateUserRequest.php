<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'   => ['sometimes', 'string', 'max:100'],
            'email'  => ['sometimes', 'email', 'max:191', Rule::unique('users', 'email')->ignore($this->route('user')->id)],
        ];
    }

    public function messages(): array
    {
        $model = trans('models.user');

        return [
            'name.string'  => trans('messages.validation.name_string', ['model' => $model]),
            'name.max'     => trans('messages.validation.name_max', ['model' => $model]),
            'email.email'  => trans('messages.validation.email_email', ['model' => $model]),
            'email.unique' => trans('messages.validation.email_unique', ['model' => $model]),
        ];
    }
}
