<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'language'    => ['required', 'string', 'max:30'],
            'source_code' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'language.required'    => trans('messages.validation.language_required', [
                'model' => trans('models.submission'),
            ]),
            'language.string'      => trans('messages.validation.language_string', [
                'model' => trans('models.submission'),
            ]),
            'language.max'         => trans('messages.validation.language_max', [
                'model' => trans('models.submission'),
            ]),
            'source_code.required' => trans('messages.validation.source_code_required', [
                'model' => trans('models.submission'),
            ]),
            'source_code.string'   => trans('messages.validation.source_code_string', [
                'model' => trans('models.submission'),
            ]),
        ];
    }
}
