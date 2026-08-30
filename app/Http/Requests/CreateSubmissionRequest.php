<?php

namespace App\Http\Requests;

use App\Enums\QuestionsType;
use App\Models\Question;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CreateSubmissionRequest extends FormRequest
{
    public const MAX_SOURCE_CODE_LENGTH = 65_535;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $question = $this->route('question');
        $questionId = $question instanceof Question
            ? $question->getKey()
            : $question;

        return [
            'language_id' => [
                'required',
                'integer',
                Rule::exists('languages', 'id')
                    ->where(fn ($query) => $query->where('is_active', true)),
                Rule::exists('question_language', 'language_id')
                    ->where(fn ($query) => $query->where('question_id', $questionId)),
            ],
            'source_code' => ['required', 'string', 'max:'.self::MAX_SOURCE_CODE_LENGTH],
        ];
    }

    public function messages(): array
    {
        return [
            'language_id.required' => trans('messages.validation.language_required', [
                'model' => trans('models.submission'),
            ]),
            'language_id.integer' => trans('messages.validation.language_id_integer', [
                'model' => trans('models.submission'),
            ]),
            'language_id.exists' => trans('messages.validation.language_not_found', [
                'model' => trans('models.submission'),
            ]),
            'source_code.required' => trans('messages.validation.source_code_required', [
                'model' => trans('models.submission'),
            ]),
            'source_code.string' => trans('messages.validation.source_code_string', [
                'model' => trans('models.submission'),
            ]),
            'source_code.max' => trans('messages.validation.source_code_max', [
                'model' => trans('models.submission'),
                'max' => self::MAX_SOURCE_CODE_LENGTH,
            ]),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $question = $this->route('question');

            if ($question instanceof Question
                && $question->question_type !== QuestionsType::Cp) {
                $validator->errors()->add(
                    'question',
                    $this->unsupportedQuestionTypeMessage()
                );
            }
        });
    }

    protected function unsupportedQuestionTypeMessage(): string
    {
        return trans('messages.validation.submission_question_type_unsupported');
    }
}
