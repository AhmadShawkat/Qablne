<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateProviderReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $model = trans('models.provider_review');

        return [
            'rating.required' => trans('providers.validation.review_rating_required', ['model' => $model]),
            'rating.integer' => trans('providers.validation.review_rating_integer', ['model' => $model]),
            'rating.between' => trans('providers.validation.review_rating_between', ['model' => $model]),
            'comment.string' => trans('providers.validation.review_comment_string', ['model' => $model]),
            'comment.max' => trans('providers.validation.review_comment_max', ['model' => $model]),
        ];
    }
}
