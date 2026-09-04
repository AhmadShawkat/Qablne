<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class ListProvidersRequest extends PaginatedListRequest
{
    protected function modelTranslationKey(): string
    {
        return 'provider';
    }

    public function rules(): array
    {
        return array_merge($this->paginatedListRules(), [
            'category_id' => ['sometimes', 'integer', 'min:1', 'exists:categories,id'],
            'country_id' => ['sometimes', 'integer', 'min:1', 'exists:countries,id'],
            'min_price' => ['sometimes', 'numeric', 'min:0'],
            'max_price' => [
                'sometimes',
                'numeric',
                'min:0',
                Rule::when($this->filled('min_price'), ['gte:min_price']),
            ],
            'min_rating' => ['sometimes', 'numeric', 'between:1,5'],
            'sort_by' => [
                'sometimes',
                'string',
                Rule::in(['hour_price', 'years_experience', 'created_at', 'rating']),
            ],
            'sort_dir' => ['sometimes', 'string', Rule::in(['asc', 'desc'])],
        ]);
    }

    public function messages(): array
    {
        $model = trans('models.provider');

        return array_merge($this->paginatedListMessages(), [
            'category_id.integer' => trans('providers.validation.provider_category_id_integer', ['model' => $model]),
            'category_id.min' => trans('providers.validation.provider_category_id_min', ['model' => $model]),
            'category_id.exists' => trans('providers.validation.provider_category_id_exists', ['model' => $model]),
            'country_id.integer' => trans('providers.validation.provider_country_id_integer', ['model' => $model]),
            'country_id.min' => trans('providers.validation.provider_country_id_min', ['model' => $model]),
            'country_id.exists' => trans('providers.validation.provider_country_id_exists', ['model' => $model]),
            'min_price.numeric' => trans('providers.validation.provider_min_price_numeric', ['model' => $model]),
            'min_price.min' => trans('providers.validation.provider_min_price_min', ['model' => $model]),
            'max_price.numeric' => trans('providers.validation.provider_max_price_numeric', ['model' => $model]),
            'max_price.min' => trans('providers.validation.provider_max_price_min', ['model' => $model]),
            'max_price.gte' => trans('providers.validation.provider_max_price_gte', ['model' => $model]),
            'min_rating.numeric' => trans('providers.validation.provider_min_rating_numeric', ['model' => $model]),
            'min_rating.between' => trans('providers.validation.provider_min_rating_between', ['model' => $model]),
            'sort_by.string' => trans('messages.validation.sort_by_string', ['model' => $model]),
            'sort_by.in' => trans('messages.validation.sort_by_in', ['model' => $model]),
            'sort_dir.string' => trans('messages.validation.sort_dir_string', ['model' => $model]),
            'sort_dir.in' => trans('messages.validation.sort_dir_in', ['model' => $model]),
        ]);
    }
}
