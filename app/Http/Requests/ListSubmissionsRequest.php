<?php

namespace App\Http\Requests;

use App\Enums\QuestionsType;
use App\Enums\SubmissionStatus;
use Illuminate\Validation\Rule;

class ListSubmissionsRequest extends PaginatedListRequest
{
    protected function modelTranslationKey(): string
    {
        return 'submission';
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        if ($this->has('mine')) {
            $this->merge([
                'mine' => filter_var(
                    $this->query('mine'),
                    FILTER_VALIDATE_BOOLEAN,
                    FILTER_NULL_ON_FAILURE
                ),
            ]);
        }
    }

    public function rules(): array
    {
        return array_merge($this->paginatedListRules(), [
            'question_id' => ['sometimes', 'integer', 'min:1', 'exists:questions,id'],
            'type' => ['sometimes', 'string', Rule::in(array_column(QuestionsType::cases(), 'value'))],
            'status' => ['sometimes', 'string', Rule::in(array_column(SubmissionStatus::cases(), 'value'))],
            'language' => ['sometimes', 'string', 'exists:languages,piston_language'],
            'user_id' => ['sometimes', 'integer', 'min:1', 'exists:users,id'],
            'mine' => ['sometimes', 'boolean'],
            'date_from' => ['sometimes', 'date_format:Y-m-d'],
            'date_to' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ]);
    }
}
