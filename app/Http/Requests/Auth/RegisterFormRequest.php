<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class RegisterFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // `name` is the single public handle: a unique, ASCII-only identifier
            // shown everywhere (groups, contests, standings). Uniqueness is checked
            // case-insensitively so look-alike handles can't be used to impersonate.
            'name' => [
                'required', 'string', 'min:3', 'max:30', 'regex:/^[A-Za-z0-9_]+$/',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (User::query()->whereRaw('LOWER(name) = ?', [strtolower((string) $value)])->exists()) {
                        $fail(trans('messages.validation.name_unique', ['model' => trans('models.user')]));
                    }
                },
            ],
            'email' => 'required|email|unique:users,email|max:191',
            'password' => 'required|string|min:8|max:32|confirmed|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => trans('messages.validation.name_required', ['model' => trans('models.user')]),
            'name.regex' => trans('messages.validation.name_format', ['model' => trans('models.user')]),
            'name.min' => trans('messages.validation.name_min', ['model' => trans('models.user')]),
            'name.max' => trans('messages.validation.name_handle_max', ['model' => trans('models.user')]),
        ];
    }
}
