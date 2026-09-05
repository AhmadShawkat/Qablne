<?php

namespace App\Http\Requests;

class DashboardSolvedQuestionsRequest extends PaginatedListRequest
{
    protected function modelTranslationKey(): string
    {
        return 'question';
    }

    public function rules(): array
    {
        $rules = $this->paginatedListRules();
        unset($rules['search']);

        return array_merge($rules, [
            'date' => ['bail', 'required', 'date_format:Y-m-d', 'date'],
            'tz' => ['sometimes', 'nullable', 'timezone'],
            'user_id' => ['prohibited'],
            'owner_id' => ['prohibited'],
        ]);
    }

    public function messages(): array
    {
        $messages = $this->paginatedListMessages();
        unset($messages['search.string']);

        return array_merge($messages, [
            'date.required' => trans('messages.validation.solved_date_required'),
            'date.date_format' => trans('messages.validation.solved_date_format'),
            'date.date' => trans('messages.validation.solved_date_format'),
            'tz.timezone' => trans('messages.validation.timezone_invalid'),
            'user_id.prohibited' => trans('messages.validation.solved_owner_prohibited'),
            'owner_id.prohibited' => trans('messages.validation.solved_owner_prohibited'),
        ]);
    }

    public function timezone(): string
    {
        return $this->validated('tz') ?? 'UTC';
    }
}
