<?php

namespace App\Http\Requests;

class ListTestCasesRequest extends PaginatedListRequest
{
    protected function modelTranslationKey(): string
    {
        return 'test_case';
    }

    public function rules(): array
    {
        $rules = $this->paginatedListRules();
        unset($rules['search']);

        return $rules;
    }

    public function messages(): array
    {
        $messages = $this->paginatedListMessages();
        unset($messages['search.string']);

        return $messages;
    }
}
