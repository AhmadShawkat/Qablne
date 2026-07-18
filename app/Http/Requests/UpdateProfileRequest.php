<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'bio'          => ['nullable', 'string', 'max:500'],
            'photo_path'   => ['nullable', 'string', 'max:500'],
            'linkedin_url' => ['nullable', 'url', 'max:500'],
            'github_url'   => ['nullable', 'url', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'bio.string'          => trans('messages.validation.bio_string', ['model' => trans('models.profile')]),
            'linkedin_url.url'    => trans('messages.validation.linkedin_url_url', ['model' => trans('models.profile')]),
            'github_url.url'      => trans('messages.validation.github_url_url', ['model' => trans('models.profile')]),
        ];
    }
}
