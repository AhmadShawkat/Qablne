<?php

namespace App\Http\Requests;

use App\Enums\QuestionsDifficulty;
use App\Enums\QuestionsType;
use Illuminate\Validation\Rule;

class ListQuestionsRequest extends PaginatedListRequest
{
    protected function modelTranslationKey(): string
    {
        return 'question';
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        // Accept true/false/1/0 for `solved`; leave genuinely invalid values as
        // null so the boolean rule rejects them with a 422.
        if ($this->has('solved')) {
            $this->merge([
                'solved' => filter_var(
                    $this->query('solved'),
                    FILTER_VALIDATE_BOOLEAN,
                    FILTER_NULL_ON_FAILURE
                ),
            ]);
        }
    }

    public function rules(): array
    {
        return array_merge($this->paginatedListRules(), [
            'difficulty' => [
                'sometimes',
                'string',
                Rule::in(array_column(QuestionsDifficulty::cases(), 'value')),
            ],
            'type' => [
                'sometimes',
                'string',
                Rule::in(array_column(QuestionsType::cases(), 'value')),
            ],
            'tag' => ['sometimes', 'integer', 'min:1', 'exists:tags,id'],
            'company' => ['sometimes', 'integer', 'min:1', 'exists:companies,id'],
            'solved' => ['sometimes', 'boolean'],
        ]);
    }

    public function messages(): array
    {
        return array_merge($this->paginatedListMessages(), [
            'difficulty.string' => trans('messages.validation.question_difficulty_string', [
                'model' => trans('models.question'),
            ]),
            'difficulty.in' => trans('messages.validation.difficulty_in', [
                'model' => trans('models.question'),
            ]),
            'type.string' => trans('messages.validation.question_type_string', [
                'model' => trans('models.question'),
            ]),
            'type.in' => trans('messages.validation.question_type_in', [
                'model' => trans('models.question'),
            ]),
            'tag.integer' => trans('messages.validation.question_tag_integer', [
                'model' => trans('models.question'),
            ]),
            'tag.min' => trans('messages.validation.question_tag_min', [
                'model' => trans('models.question'),
            ]),
            'tag.exists' => trans('messages.validation.question_tag_exists', [
                'model' => trans('models.question'),
            ]),
            'company.integer' => trans('messages.validation.question_company_integer', [
                'model' => trans('models.question'),
            ]),
            'company.min' => trans('messages.validation.question_company_min', [
                'model' => trans('models.question'),
            ]),
            'company.exists' => trans('messages.validation.question_company_exists', [
                'model' => trans('models.question'),
            ]),
            'solved.boolean' => trans('messages.validation.question_solved_boolean', [
                'model' => trans('models.question'),
            ]),
        ]);
    }
}
