<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateUserSolvedQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id'       => ['required', 'integer', 'exists:users,id'],
            'question_id'   => [
                'required',
                'integer',
                'exists:questions,id',
                Rule::unique('user_solved_questions')
                    ->where('user_id', $this->user_id),
            ],
            'submission_id' => ['nullable', 'integer', 'exists:submissions,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.required'      => trans('messages.validation.user_id_required', [
                'model' => trans('models.user_solved_question'),
            ]),
            'user_id.integer'       => trans('messages.validation.user_id_integer', [
                'model' => trans('models.user_solved_question'),
            ]),
            'user_id.exists'        => trans('messages.validation.user_id_exists', [
                'model' => trans('models.user_solved_question'),
            ]),
            'question_id.required'  => trans('messages.validation.question_id_required', [
                'model' => trans('models.user_solved_question'),
            ]),
            'question_id.integer'   => trans('messages.validation.question_id_integer', [
                'model' => trans('models.user_solved_question'),
            ]),
            'question_id.exists'    => trans('messages.validation.question_id_exists', [
                'model' => trans('models.user_solved_question'),
            ]),
            'question_id.unique'    => trans('messages.validation.question_id_unique', [
                'model' => trans('models.user_solved_question'),
            ]),
            'submission_id.integer' => trans('messages.validation.submission_id_integer', [
                'model' => trans('models.user_solved_question'),
            ]),
            'submission_id.exists'  => trans('messages.validation.submission_id_exists', [
                'model' => trans('models.user_solved_question'),
            ]),
        ];
    }
}
