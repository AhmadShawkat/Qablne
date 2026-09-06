<?php

namespace App\Http\Requests;

use App\Enums\QuestionsDifficulty;
use App\Enums\QuestionsType;
use App\Enums\QuestionVisibility;
use Illuminate\Validation\Rule;

class ListOwnedQuestionsRequest extends PaginatedListRequest
{
    protected function modelTranslationKey(): string
    {
        return 'question';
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
            'visibility' => [
                'sometimes',
                'string',
                Rule::in(array_column(QuestionVisibility::cases(), 'value')),
            ],
            'tag' => ['sometimes', 'integer', 'min:1', 'exists:tags,id'],
            'company' => ['sometimes', 'integer', 'min:1', 'exists:companies,id'],
        ]);
    }

    public function messages(): array
    {
        return array_merge($this->paginatedListMessages(), [
            'difficulty.in' => trans('messages.validation.difficulty_in', [
                'model' => trans('models.question'),
            ]),
            'type.in' => trans('messages.validation.question_type_in', [
                'model' => trans('models.question'),
            ]),
            'visibility.in' => trans('messages.validation.question_visibility_in', [
                'model' => trans('models.question'),
            ]),
        ]);
    }
}
