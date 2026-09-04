<?php

namespace App\Http\Requests;

class ListProviderReviewsRequest extends PaginatedListRequest
{
    protected function modelTranslationKey(): string
    {
        return 'provider_review';
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return $this->paginatedListRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->paginatedListMessages();
    }
}
