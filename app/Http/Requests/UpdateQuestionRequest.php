<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $questionId = $this->route('question');

        return [
            'title'             => ['sometimes', 'string', 'max:255', Rule::unique('questions', 'title')->ignore($questionId)],
            'question_type'     => ['sometimes', 'string', 'in:cp,oop,sql'],
            'statement'         => ['sometimes', 'string'],
            'allowed_languages' => ['nullable', 'json'],
            'driver_code'       => ['nullable', 'string'],
            'schema_sql'        => ['nullable', 'string'],
            'time_limit_ms'     => ['nullable', 'integer', 'min:1', 'max:10000'],
            'memory_limit_mb'   => ['nullable', 'integer', 'min:1', 'max:1024'],
            'difficulty'        => ['sometimes', 'string', 'in:easy,medium,hard'],
            'tags'              => ['nullable', 'array'],
            'tags.*'            => ['exists:tags,id'],
            'companies'         => ['nullable', 'array'],
            'companies.*'       => ['exists:companies,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.unique'           => trans('messages.validation.title_unique',   ['model' => trans('models.question')]),
            'question_type.in'       => trans('messages.validation.question_type_in',       ['model' => trans('models.question')]),
            'difficulty.in'          => trans('messages.validation.difficulty_in',           ['model' => trans('models.question')]),
            'tags.*.exists'          => trans('messages.validation.tag_not_found'),
            'companies.*.exists'     => trans('messages.validation.company_not_found'),
        ];
    }
}
