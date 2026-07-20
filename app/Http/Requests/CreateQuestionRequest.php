<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // authorization is done in the Policy
    }

    public function rules(): array
    {
        return [
            'title'             => ['required', 'string', 'max:255', 'unique:questions,title'],
            'question_type'     => ['required', 'string', 'in:cp,oop,sql'],
            'statement'         => ['required', 'string'],
            'allowed_languages' => ['nullable', 'json'],
            'driver_code'       => ['nullable', 'string'],
            'schema_sql'        => ['nullable', 'string'],
            'time_limit_ms'     => ['nullable', 'integer', 'min:1', 'max:10000'],
            'memory_limit_mb'   => ['nullable', 'integer', 'min:1', 'max:1024'],
            'difficulty'        => ['required', 'string', 'in:easy,medium,hard'],
            'tags'              => ['nullable', 'array'],
            'tags.*'            => ['exists:tags,id'],
            'companies'         => ['nullable', 'array'],
            'companies.*'       => ['exists:companies,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'         => trans('messages.validation.title_required', ['model' => trans('models.question')]),
            'title.unique'           => trans('messages.validation.title_unique',   ['model' => trans('models.question')]),
            'question_type.required' => trans('messages.validation.question_type_required', ['model' => trans('models.question')]),
            'question_type.in'       => trans('messages.validation.question_type_in',       ['model' => trans('models.question')]),
            'statement.required'     => trans('messages.validation.statement_required',     ['model' => trans('models.question')]),
            'difficulty.required'    => trans('messages.validation.difficulty_required',    ['model' => trans('models.question')]),
            'difficulty.in'          => trans('messages.validation.difficulty_in',           ['model' => trans('models.question')]),
            'tags.*.exists'          => trans('messages.validation.tag_not_found'),
            'companies.*.exists'     => trans('messages.validation.company_not_found'),
        ];
    }
}
