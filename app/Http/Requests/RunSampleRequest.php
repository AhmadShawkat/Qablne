<?php

namespace App\Http\Requests;

use App\Models\Question;
use Illuminate\Validation\Validator;

class RunSampleRequest extends CreateSubmissionRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'user_id' => ['prohibited'],
            'piston_language' => ['prohibited'],
            'driver_code' => ['prohibited'],
        ]);
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'user_id.prohibited' => trans('messages.validation.sample_run_user_id_prohibited'),
            'piston_language.prohibited' => trans('messages.validation.sample_run_piston_language_prohibited'),
            'driver_code.prohibited' => trans('messages.validation.sample_run_driver_code_prohibited'),
        ]);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $question = $this->route('question');

            if ($question instanceof Question
                && ! $question->testCases()->sample()->exists()) {
                $validator->errors()->add(
                    'question',
                    trans('messages.validation.sample_run_no_samples')
                );
            }
        });
    }
}
