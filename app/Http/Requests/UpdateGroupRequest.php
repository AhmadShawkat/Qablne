<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $closesAt = ['sometimes', 'nullable', 'date'];

        if (filled($this->input('registration_opens_at'))) {
            $closesAt[] = 'after:registration_opens_at';
        }

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'visibility' => ['sometimes', 'string', 'in:public,private'],
            'join_policy' => ['sometimes', 'string', 'in:open,approval_required'],
            'registration_opens_at' => ['sometimes', 'nullable', 'date'],
            'registration_closes_at' => $closesAt,
        ];
    }

    public function messages(): array
    {
        $model = trans('models.group');

        return [
            'name.required' => trans('groups.validation.name_required', ['model' => $model]),
            'name.max' => trans('groups.validation.name_max', ['model' => $model]),
            'description.max' => trans('groups.validation.description_max', ['model' => $model]),
            'visibility.in' => trans('groups.validation.visibility_in', ['model' => $model]),
            'join_policy.in' => trans('groups.validation.join_policy_in', ['model' => $model]),
            'registration_opens_at.date' => trans('groups.validation.registration_opens_date', ['model' => $model]),
            'registration_closes_at.date' => trans('groups.validation.registration_closes_date', ['model' => $model]),
            'registration_closes_at.after' => trans('groups.validation.registration_closes_after', ['model' => $model]),
        ];
    }
}
