<?php

namespace App\Http\Requests;

use App\Enums\QuestionVisibility;
use Illuminate\Validation\Rule;

class ListSheetsRequest extends PaginatedListRequest
{
    protected function modelTranslationKey(): string
    {
        return 'sheet';
    }

    public function rules(): array
    {
        return array_merge($this->paginatedListRules(), [
            'visibility' => [
                'sometimes',
                'string',
                Rule::in(array_column(QuestionVisibility::cases(), 'value')),
            ],
        ]);
    }

    public function messages(): array
    {
        return array_merge($this->paginatedListMessages(), [
            'visibility.in' => trans('sheets.validation.visibility_in', [
                'model' => trans('models.sheet'),
            ]),
        ]);
    }
}
