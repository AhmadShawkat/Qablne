<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InviteGroupMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        $group = $this->route('group');

        return $group !== null && $this->user()?->can('manageMembers', $group) === true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[A-Za-z0-9_]+$/', 'exists:users,name'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->name)) {
            $this->merge(['name' => trim($this->name)]);
        }
    }

    public function messages(): array
    {
        return [
            'name.required' => trans('groups.validation.member_name_required'),
            'name.string' => trans('groups.validation.member_name_string'),
            'name.min' => trans('groups.validation.member_name_min'),
            'name.max' => trans('groups.validation.member_name_max'),
            'name.regex' => trans('groups.validation.member_name_format'),
            'name.exists' => trans('groups.validation.member_name_exists'),
        ];
    }
}
