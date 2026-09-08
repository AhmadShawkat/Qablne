<?php

namespace App\Http\Requests;

use App\Enums\GroupMemberStatus;
use Illuminate\Validation\Rule;

class ListGroupMembersRequest extends PaginatedListRequest
{
    protected function modelTranslationKey(): string
    {
        return 'group_member';
    }

    public function rules(): array
    {
        return array_merge($this->paginatedListRules(), [
            'status' => [
                'sometimes',
                'string',
                Rule::in(array_column(GroupMemberStatus::cases(), 'value')),
            ],
        ]);
    }

    public function messages(): array
    {
        return array_merge($this->paginatedListMessages(), [
            'status.in' => trans('groups.validation.member_status_in', [
                'model' => trans('models.group_member'),
            ]),
        ]);
    }
}
