<?php

namespace App\Http\Requests;

use App\Enums\GroupJoinPolicy;
use App\Enums\QuestionVisibility;
use Illuminate\Validation\Rule;

class ListGroupsRequest extends PaginatedListRequest
{
    protected function modelTranslationKey(): string
    {
        return 'group';
    }

    public function rules(): array
    {
        return array_merge($this->paginatedListRules(), [
            'visibility' => [
                'sometimes',
                'string',
                Rule::in(array_column(QuestionVisibility::cases(), 'value')),
            ],
            'join_policy' => [
                'sometimes',
                'string',
                Rule::in(array_column(GroupJoinPolicy::cases(), 'value')),
            ],
        ]);
    }

    public function messages(): array
    {
        $model = trans('models.group');

        return array_merge($this->paginatedListMessages(), [
            'visibility.in' => trans('groups.validation.visibility_in', ['model' => $model]),
            'join_policy.in' => trans('groups.validation.join_policy_in', ['model' => $model]),
        ]);
    }
}
