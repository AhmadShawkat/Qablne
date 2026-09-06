<?php

namespace App\Http\Requests;

use App\Enums\CoachApplicationStatus;
use Illuminate\Validation\Rule;

class ListCoachApplicationsRequest extends PaginatedListRequest
{
    protected function modelTranslationKey(): string
    {
        return 'coach_application';
    }

    public function rules(): array
    {
        return array_merge($this->paginatedListRules(), [
            'status' => [
                'sometimes',
                'string',
                Rule::in(array_column(CoachApplicationStatus::cases(), 'value')),
            ],
        ]);
    }

    public function messages(): array
    {
        return array_merge($this->paginatedListMessages(), [
            'status.in' => trans('coaches.validation.application_status_in', [
                'model' => trans('models.coach_application'),
            ]),
        ]);
    }
}
