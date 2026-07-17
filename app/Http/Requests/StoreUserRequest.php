<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'email', 'max:191', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:32', 'confirmed', 'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/'],
            'role'     => ['required', 'in:student,provider,admin'],
            'status'   => ['sometimes', new Enum(UserStatus::class)],
        ];
    }

    public function messages(): array
    {
        $model = trans('models.user');

        return [
            'name.required' => trans('messages.validation.name_required', ['model' => $model]),
            'name.string'   => trans('messages.validation.name_string', ['model' => $model]),
            'name.max'      => trans('messages.validation.name_max', ['model' => $model]),
            'email.required' => trans('messages.validation.email_required', ['model' => $model]),
            'email.email'    => trans('messages.validation.email_email', ['model' => $model]),
            'email.unique'   => trans('messages.validation.email_unique', ['model' => $model]),
            'password.required' => trans('messages.validation.password_required', ['model' => $model]),
            'role.required'  => trans('messages.validation.role_required', ['model' => $model]),
            'role.Illuminate\Validation\Rules\Enum' => trans('messages.validation.role_enum', ['model' => $model]),
            'status.Illuminate\Validation\Rules\Enum' => trans('messages.validation.status_enum', ['model' => $model]),
        ];
    }
}
