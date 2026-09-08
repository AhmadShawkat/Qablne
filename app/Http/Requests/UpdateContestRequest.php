<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateContestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'starts_at' => ['sometimes', 'date'],
            'ends_at' => ['sometimes', 'date', 'after:starts_at'],
            'freeze_minutes' => ['sometimes', 'integer', 'min:0'],
            'allow_virtual' => ['sometimes', 'boolean'],
            'is_team_based' => ['sometimes', 'boolean'],
            'penalty_per_wrong' => ['sometimes', 'integer', 'min:0', 'max:1440'],
            'status' => ['sometimes', 'string', 'in:draft,published'],
            'group_id' => ['sometimes', 'nullable', 'integer', 'exists:groups,id'],
        ];
    }

    public function messages(): array
    {
        $model = trans('models.contest');

        return [
            'title.max' => trans('contests.validation.title_max', ['model' => $model]),
            'ends_at.after' => trans('contests.validation.ends_after_start', ['model' => $model]),
            'status.in' => trans('contests.validation.status_in', ['model' => $model]),
            'group_id.integer' => trans('contests.validation.group_id_integer', ['model' => $model]),
            'group_id.exists' => trans('contests.validation.group_id_exists', ['model' => $model]),
        ];
    }
}
