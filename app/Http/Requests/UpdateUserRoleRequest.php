<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateUserRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'role' => ['required', new Enum(UserRole::class)],
        ];
    }

    public function messages(): array
    {
        $model = trans('models.user');

        return [
            'role.required' => trans('messages.validation.role_required', ['model' => $model]),
            'role.Illuminate\Validation\Rules\Enum' => trans('messages.validation.role_enum', ['model' => $model]),
        ];
    }
}
