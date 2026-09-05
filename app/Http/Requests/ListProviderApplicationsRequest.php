<?php

namespace App\Http\Requests;

use App\Enums\ProviderApplicationStatus;
use Illuminate\Validation\Rule;

class ListProviderApplicationsRequest extends PaginatedListRequest
{
    protected function modelTranslationKey(): string
    {
        return 'provider_application';
    }

    public function rules(): array
    {
        return array_merge($this->paginatedListRules(), [
            'status' => [
                'sometimes',
                'string',
                Rule::in(array_column(ProviderApplicationStatus::cases(), 'value')),
            ],
        ]);
    }

    public function messages(): array
    {
        return array_merge($this->paginatedListMessages(), [
            'status.in' => trans('providers.validation.application_status_in', [
                'model' => trans('models.provider_application'),
            ]),
        ]);
    }
}
