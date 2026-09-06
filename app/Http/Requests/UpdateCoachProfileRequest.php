<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCoachProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'bio' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'codeforces_url' => ['sometimes', 'nullable', 'url', 'max:500'],
            'leetcode_url' => ['sometimes', 'nullable', 'url', 'max:500'],
            'github_url' => ['sometimes', 'nullable', 'url', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
            'category_ids' => ['sometimes', 'array', 'min:1'],
            'category_ids.*' => ['integer', 'distinct', 'exists:categories,id'],
        ];
    }

    public function messages(): array
    {
        $model = trans('models.coach');

        return [
            'bio.string' => trans('coaches.validation.bio_string', ['model' => $model]),
            'bio.max' => trans('coaches.validation.bio_max', ['model' => $model]),
            'codeforces_url.url' => trans('coaches.validation.url_invalid', ['model' => $model]),
            'codeforces_url.max' => trans('coaches.validation.url_max', ['model' => $model]),
            'leetcode_url.url' => trans('coaches.validation.url_invalid', ['model' => $model]),
            'leetcode_url.max' => trans('coaches.validation.url_max', ['model' => $model]),
            'github_url.url' => trans('coaches.validation.url_invalid', ['model' => $model]),
            'github_url.max' => trans('coaches.validation.url_max', ['model' => $model]),
            'is_active.boolean' => trans('coaches.validation.is_active_boolean', ['model' => $model]),
            'category_ids.array' => trans('coaches.validation.category_ids_array', ['model' => $model]),
            'category_ids.min' => trans('coaches.validation.category_ids_min', ['model' => $model]),
            'category_ids.*.integer' => trans('coaches.validation.category_ids_integer', ['model' => $model]),
            'category_ids.*.distinct' => trans('coaches.validation.category_ids_distinct', ['model' => $model]),
            'category_ids.*.exists' => trans('coaches.validation.category_ids_exists', ['model' => $model]),
        ];
    }
}
