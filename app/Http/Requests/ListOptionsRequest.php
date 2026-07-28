<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

abstract class ListOptionsRequest extends PaginatedListRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $name = $this->query('name');

        if (is_string($name)) {
            $this->merge(['name' => trim($name)]);
        }
    }

    public function rules(): array
    {
        return array_merge($this->paginatedListRules(), [
            'name' => ['sometimes', 'nullable', 'string'],
            'sort_by' => ['sometimes', 'string', Rule::in(['name'])],
            'sort_dir' => ['sometimes', 'string', Rule::in(['asc', 'desc'])],
        ]);
    }

    public function messages(): array
    {
        $model = trans('models.'.$this->modelTranslationKey());

        return array_merge($this->paginatedListMessages(), [
            'name.string' => trans('messages.validation.name_string', [
                'model' => $model,
            ]),
            'sort_by.string' => trans('messages.validation.sort_by_string', [
                'model' => $model,
            ]),
            'sort_by.in' => trans('messages.validation.sort_by_in', [
                'model' => $model,
            ]),
            'sort_dir.string' => trans('messages.validation.sort_dir_string', [
                'model' => $model,
            ]),
            'sort_dir.in' => trans('messages.validation.sort_dir_in', [
                'model' => $model,
            ]),
        ]);
    }
}
