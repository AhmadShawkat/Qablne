<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreContestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'starts_at' => ['required', 'date', 'after_or_equal:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'freeze_minutes' => ['sometimes', 'integer', 'min:0'],
            'allow_virtual' => ['sometimes', 'boolean'],
            'is_team_based' => ['sometimes', 'boolean'],
            'penalty_per_wrong' => ['sometimes', 'integer', 'min:0', 'max:1440'],
            'status' => ['sometimes', 'string', 'in:draft,published'],
            'group_id' => ['sometimes', 'nullable', 'integer', 'exists:groups,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $start = $this->date('starts_at');
            $end = $this->date('ends_at');
            $freeze = (int) $this->input('freeze_minutes', 0);

            if ($start && $end && $freeze > 0 && $freeze > $start->diffInMinutes($end)) {
                $validator->errors()->add(
                    'freeze_minutes',
                    trans('contests.validation.freeze_exceeds_duration', ['model' => trans('models.contest')])
                );
            }
        });
    }

    public function messages(): array
    {
        $model = trans('models.contest');

        return [
            'title.required' => trans('contests.validation.title_required', ['model' => $model]),
            'title.max' => trans('contests.validation.title_max', ['model' => $model]),
            'starts_at.required' => trans('contests.validation.starts_at_required', ['model' => $model]),
            'starts_at.after_or_equal' => trans('contests.validation.starts_at_future', ['model' => $model]),
            'ends_at.required' => trans('contests.validation.ends_at_required', ['model' => $model]),
            'ends_at.after' => trans('contests.validation.ends_after_start', ['model' => $model]),
            'freeze_minutes.integer' => trans('contests.validation.freeze_integer', ['model' => $model]),
            'penalty_per_wrong.integer' => trans('contests.validation.penalty_integer', ['model' => $model]),
            'status.in' => trans('contests.validation.status_in', ['model' => $model]),
            'group_id.integer' => trans('contests.validation.group_id_integer', ['model' => $model]),
            'group_id.exists' => trans('contests.validation.group_id_exists', ['model' => $model]),
        ];
    }
}
