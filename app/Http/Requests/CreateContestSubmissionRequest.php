<?php

namespace App\Http\Requests;

use App\Enums\QuestionsType;
use App\Models\Contest;
use App\Models\Question;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateContestSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $question = $this->contestProblemQuestion();
        $type = $question?->question_type;

        $rules = [
            'source_code' => ['required', 'string', 'max:'.CreateSubmissionRequest::MAX_SOURCE_CODE_LENGTH],
        ];

        // Unknown alias → the controller resolves it and 404s; don't impose
        // language rules we can't evaluate without the target question.
        if ($question === null) {
            return $rules;
        }

        if ($type === QuestionsType::Sql) {
            $rules['language_id'] = ['prohibited'];
        } else {
            $rules['language_id'] = [
                'required',
                'integer',
                Rule::exists('languages', 'id')
                    ->where(fn ($query) => $query->where('is_active', true)),
                Rule::exists('question_language', 'language_id')
                    ->where(fn ($query) => $query->where('question_id', $question?->getKey())),
            ];
        }

        return $rules;
    }

    public function contestProblemQuestion(): ?Question
    {
        $contest = $this->route('contest');
        $alias = $this->route('alias');

        if (! $contest instanceof Contest || ! is_string($alias)) {
            return null;
        }

        return $contest->problems()
            ->where('alias', strtoupper($alias))
            ->first()?->question;
    }

    public function messages(): array
    {
        return [
            'language_id.required' => trans('messages.validation.language_required', ['model' => trans('models.submission')]),
            'language_id.exists' => trans('messages.validation.language_not_found', ['model' => trans('models.submission')]),
            'language_id.prohibited' => trans('messages.validation.sql_language_prohibited', ['model' => trans('models.submission')]),
            'source_code.required' => trans('messages.validation.source_code_required', ['model' => trans('models.submission')]),
            'source_code.max' => trans('messages.validation.source_code_max', [
                'model' => trans('models.submission'),
                'max' => CreateSubmissionRequest::MAX_SOURCE_CODE_LENGTH,
            ]),
        ];
    }
}
