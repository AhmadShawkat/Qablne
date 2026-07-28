<?php

namespace App\Http\Requests;

use App\Enums\QuestionsDifficulty;
use App\Enums\QuestionsType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListQuestionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $search = $this->query('search');

        if (is_string($search)) {
            $this->merge(['search' => trim($search)]);
        }
    }

    public function rules(): array
    {
        return [
            'search' => ['sometimes', 'nullable', 'string'],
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
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'search.string' => trans('messages.validation.question_search_string', [
                'model' => trans('models.question'),
            ]),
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
            'page.integer' => trans('messages.validation.page_integer', [
                'model' => trans('models.question'),
            ]),
            'page.min' => trans('messages.validation.page_min', [
                'model' => trans('models.question'),
            ]),
            'per_page.integer' => trans('messages.validation.per_page_integer', [
                'model' => trans('models.question'),
            ]),
            'per_page.min' => trans('messages.validation.per_page_min', [
                'model' => trans('models.question'),
            ]),
            'per_page.max' => trans('messages.validation.per_page_max', [
                'model' => trans('models.question'),
            ]),
        ];
    }
}
