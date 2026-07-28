<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

abstract class PaginatedListRequest extends FormRequest
{
    abstract protected function modelTranslationKey(): string;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $search = $this->query('search');

        if (is_string($search)) {
            $this->merge(['search' => trim($search)]);
        }
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function paginatedListRules(): array
    {
        return [
            'search' => ['sometimes', 'nullable', 'string'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function paginatedListMessages(): array
    {
        $model = trans('models.'.$this->modelTranslationKey());

        return [
            'search.string' => trans('messages.validation.search_string', [
                'model' => $model,
            ]),
            'page.integer' => trans('messages.validation.page_integer', [
                'model' => $model,
            ]),
            'page.min' => trans('messages.validation.page_min', [
                'model' => $model,
            ]),
            'per_page.integer' => trans('messages.validation.per_page_integer', [
                'model' => $model,
            ]),
            'per_page.min' => trans('messages.validation.per_page_min', [
                'model' => $model,
            ]),
            'per_page.max' => trans('messages.validation.per_page_max', [
                'model' => $model,
            ]),
        ];
    }
}
