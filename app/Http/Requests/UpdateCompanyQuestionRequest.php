<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCompanyQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $companyQuestion = $this->route('companyQuestion');

        return [
            'company_id' => [
                'required',
                'integer',
                'exists:companies,id',
                Rule::unique('company_question')
                    ->where(function ($query) {
                        return $query->where('question_id', $this->question_id);
                    })
                    ->ignore($companyQuestion->id),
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
        return (new CreateCompanyQuestionRequest())->messages();
    }
}
