<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RejectGroupMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'note' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        $model = trans('models.group_member');

        return [
            'note.string' => trans('groups.validation.member_note_string', ['model' => $model]),
            'note.max' => trans('groups.validation.member_note_max', ['model' => $model]),
        ];
    }
}
