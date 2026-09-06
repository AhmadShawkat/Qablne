<?php

namespace App\Http\Requests;

use App\Enums\SubmissionStatus;
use Illuminate\Validation\Rule;

class ListQuestionSubmissionsRequest extends PaginatedListRequest
{
    protected function modelTranslationKey(): string
    {
        return 'submission';
    }

    public function rules(): array
    {
        return array_merge($this->paginatedListRules(), [
            'status' => [
                'sometimes',
                'string',
                Rule::in(array_column(SubmissionStatus::cases(), 'value')),
            ],
            'user_id' => ['sometimes', 'integer', 'exists:users,id'],
        ]);
    }

    public function messages(): array
    {
        return array_merge($this->paginatedListMessages(), [
            'status.in' => trans('messages.validation.submission_status_in', [
                'model' => trans('models.submission'),
            ]),
            'user_id.integer' => trans('messages.validation.submission_user_id_integer', [
                'model' => trans('models.submission'),
            ]),
            'user_id.exists' => trans('messages.validation.submission_user_id_exists', [
                'model' => trans('models.submission'),
            ]),
        ]);
    }
}
