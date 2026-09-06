<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddContestProblemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'question_id' => ['required', 'integer', 'exists:questions,id'],
            'alias' => ['sometimes', 'nullable', 'string', 'regex:/^[A-Za-z]{1,3}$/'],
            'points' => ['sometimes', 'integer', 'min:1'],
            'position' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        $model = trans('models.contest');

        return [
            'question_id.required' => trans('contests.validation.question_id_required', ['model' => $model]),
            'question_id.exists' => trans('contests.validation.question_id_exists', ['model' => $model]),
            'alias.regex' => trans('contests.validation.alias_format', ['model' => $model]),
            'points.integer' => trans('contests.validation.points_integer', ['model' => $model]),
            'points.min' => trans('contests.validation.points_min', ['model' => $model]),
        ];
    }
}
