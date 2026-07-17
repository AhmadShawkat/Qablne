<?php

namespace App\Http\Requests;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateUserStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', new Enum(UserStatus::class)],
        ];
    }

    public function messages(): array
    {
        $model = trans('models.user');

        return [
            'status.required' => trans('messages.validation.status_required', ['model' => $model]),
            'status.Illuminate\Validation\Rules\Enum' => trans('messages.validation.status_enum', ['model' => $model]),
        ];
    }
}
