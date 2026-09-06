<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTutorialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'body' => ['required', 'string'],
            'video_urls' => ['sometimes', 'nullable', 'array'],
            'video_urls.*.url' => ['required_with:video_urls', 'url', 'max:500'],
            'video_urls.*.title' => ['sometimes', 'nullable', 'string', 'max:200'],
        ];
    }

    public function messages(): array
    {
        $model = trans('models.tutorial');

        return [
            'body.required' => trans('tutorials.validation.body_required', ['model' => $model]),
            'body.string' => trans('tutorials.validation.body_string', ['model' => $model]),
            'video_urls.array' => trans('tutorials.validation.video_urls_array', ['model' => $model]),
            'video_urls.*.url.required_with' => trans('tutorials.validation.video_url_required', ['model' => $model]),
            'video_urls.*.url.url' => trans('tutorials.validation.video_url_invalid', ['model' => $model]),
            'video_urls.*.url.max' => trans('tutorials.validation.video_url_max', ['model' => $model]),
            'video_urls.*.title.max' => trans('tutorials.validation.video_title_max', ['model' => $model]),
        ];
    }
}
