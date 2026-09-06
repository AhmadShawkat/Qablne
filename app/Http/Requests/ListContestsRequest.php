<?php

namespace App\Http\Requests;

use App\Enums\ContestStatus;
use Illuminate\Validation\Rule;

class ListContestsRequest extends PaginatedListRequest
{
    protected function modelTranslationKey(): string
    {
        return 'contest';
    }

    public function rules(): array
    {
        return array_merge($this->paginatedListRules(), [
            'status' => [
                'sometimes',
                'string',
                Rule::in(array_column(ContestStatus::cases(), 'value')),
            ],
        ]);
    }

    public function messages(): array
    {
        return array_merge($this->paginatedListMessages(), [
            'status.in' => trans('contests.validation.status_in', [
                'model' => trans('models.contest'),
            ]),
        ]);
    }
}
