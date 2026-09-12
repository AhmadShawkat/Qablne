<?php

namespace App\Http\Requests;

class ListGroupInvitationsRequest extends PaginatedListRequest
{
    protected function modelTranslationKey(): string
    {
        return 'group_member';
    }

    public function rules(): array
    {
        return $this->paginatedListRules();
    }

    public function messages(): array
    {
        return $this->paginatedListMessages();
    }
}
