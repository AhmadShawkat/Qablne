<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateCompanyQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'company_id' => [
                'required',
                'integer',
                'exists:companies,id',
                Rule::unique('company_question')->where(function ($query) {
                    return $query->where('question_id', $this->question_id);
                }),
            ],
            'question_id' => [
                'required',
                'integer',
                'exists:questions,id',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'company_id.required' => trans('messages.validation.company_id_required', ['model' => trans('models.company_question')]),
            'company_id.integer'  => trans('messages.validation.company_id_integer',  ['model' => trans('models.company_question')]),
            'company_id.exists'   => trans('messages.validation.company_id_exists',   ['model' => trans('models.company_question')]),
            'company_id.unique'   => trans('messages.validation.company_question_already_exists', ['model' => trans('models.company_question')]),
            'question_id.required'=> trans('messages.validation.question_id_required', ['model' => trans('models.company_question')]),
            'question_id.integer' => trans('messages.validation.question_id_integer',  ['model' => trans('models.company_question')]),
            'question_id.exists'  => trans('messages.validation.question_id_exists',   ['model' => trans('models.company_question')]),
        ];
    }
}
