<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateTestCaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // authorization is handled in the Policy, not the request
    }

    public function rules(): array
    {
        return [
            'input'            => ['nullable', 'string'],
            'expected_output'  => ['nullable', 'string'],
            'expected_result'  => ['nullable', 'array'],
            'is_sample'        => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'input.string'            => trans('messages.validation.string', ['model' => trans('models.test_case')]),
            'expected_output.string'  => trans('messages.validation.string', ['model' => trans('models.test_case')]),
            'expected_result.array'   => trans('messages.validation.array',  ['model' => trans('models.test_case')]),
            'is_sample.boolean'       => trans('messages.validation.boolean', ['model' => trans('models.test_case')]),
        ];
    }
}
