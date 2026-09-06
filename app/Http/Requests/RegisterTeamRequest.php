<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class RegisterTeamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'member_ids' => ['required', 'array', 'min:1'],
            'member_ids.*' => ['integer', 'distinct', 'exists:users,id'],
            'captain_id' => ['required', 'integer', 'exists:users,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $members = $this->input('member_ids', []);
            $captain = $this->input('captain_id');

            if (is_array($members) && $captain !== null && ! in_array((int) $captain, array_map('intval', $members), true)) {
                $validator->errors()->add(
                    'captain_id',
                    trans('contests.validation.captain_in_members', ['model' => trans('models.contest')])
                );
            }
        });
    }

    public function messages(): array
    {
        $model = trans('models.contest');

        return [
            'name.required' => trans('contests.validation.team_name_required', ['model' => $model]),
            'member_ids.required' => trans('contests.validation.members_required', ['model' => $model]),
            'member_ids.*.exists' => trans('contests.validation.member_exists', ['model' => $model]),
            'member_ids.*.distinct' => trans('contests.validation.members_distinct', ['model' => $model]),
            'captain_id.required' => trans('contests.validation.captain_required', ['model' => $model]),
            'captain_id.exists' => trans('contests.validation.captain_exists', ['model' => $model]),
        ];
    }
}
