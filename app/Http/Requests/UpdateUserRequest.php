<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Remove role and status fields if the authenticated user is not an admin.
     * Non‑admin users should only be able to update their name and email.
     */
    protected function prepareForValidation(): void
    {
        /** @var User|null $user */
        $user = $this->user();

        if ($user && ! $user->isAdmin()) {
            $this->request->remove('role');
            $this->request->remove('status');
        }
    }

    public function rules(): array
    {
        return [
            'name'   => ['sometimes', 'string', 'max:100'],
            'email'  => ['sometimes', 'email', 'max:191', 'unique:users,email,'.$this->route('user')->id],
            'role'   => ['sometimes', new Enum(UserRole::class)],
            'status' => ['sometimes', new Enum(UserStatus::class)],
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
            'role.Illuminate\Validation\Rules\Enum' => trans('messages.validation.role_enum', ['model' => $model]),
            'status.Illuminate\Validation\Rules\Enum' => trans('messages.validation.status_enum', ['model' => $model]),
        ];
    }
}
