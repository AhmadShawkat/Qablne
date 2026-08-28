<?php

namespace App\Http\Requests;

use App\Enums\QuestionsType;
use App\Models\Language;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * question_type is 'sometimes' on update — if the admin isn't changing it,
     * fall back to the question's current type so the languages/driver_code
     * rules still apply correctly.
     */
    protected function resolvedQuestionType(): ?string
    {
        return $this->input('question_type') ?? $this->currentQuestionType();
    }

    protected function currentQuestionType(): ?string
    {
        $type = $this->route('question')?->question_type;

        return $type instanceof QuestionsType ? $type->value : $type;
    }

    protected function isTransitioningTo(string $type): bool
    {
        return $this->has('question_type')
            && $this->currentQuestionType() !== $type
            && $this->input('question_type') === $type;
    }

    public function rules(): array
    {
        $questionId = $this->route('question');
        $requiresLanguages = $this->isTransitioningTo('oop')
            || ($this->isTransitioningTo('cp')
                && $this->currentQuestionType() === 'sql');

        $type = $this->resolvedQuestionType();

        return [
            'title'           => ['sometimes', 'string', 'max:255', Rule::unique('questions', 'title')->ignore($questionId)],
            'question_type'   => ['sometimes', 'string', 'in:cp,oop,sql'],
            'statement'       => ['sometimes', 'string'],
            'schema_sql' => [
                Rule::requiredIf($this->isTransitioningTo('sql')),
                Rule::prohibitedIf(in_array($type, ['cp', 'oop'], true)),
                'string',
            ],
            'time_limit_ms'   => ['nullable', 'integer', 'min:1', 'max:10000'],
            'memory_limit_mb' => ['nullable', 'integer', 'min:1', 'max:1024'],
            'difficulty'      => ['sometimes', 'string', 'in:easy,medium,hard'],
            'tags'            => ['nullable', 'array'],
            'tags.*'          => ['exists:tags,id'],
            'companies'       => ['nullable', 'array'],
            'companies.*'     => ['exists:companies,id'],

            'languages' => [
                Rule::requiredIf($requiresLanguages),
                Rule::prohibitedIf($type === 'sql'),
                'array',
                'min:1',
            ],
            'languages.*.language_id' => [
                'required_with:languages',
                'integer',
                'distinct',
                'exists:languages,id',
            ],
            'languages.*.driver_code' => [
                Rule::requiredIf($type === 'oop' && $this->has('languages')),
                Rule::prohibitedIf($type === 'cp'),
                'nullable',
                'string',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'title.unique'                        => trans('messages.validation.title_unique', ['model' => trans('models.question')]),
            'question_type.in'                     => trans('messages.validation.question_type_in', ['model' => trans('models.question')]),
            'difficulty.in'                        => trans('messages.validation.difficulty_in', ['model' => trans('models.question')]),
            'tags.*.exists'                         => trans('messages.validation.tag_not_found'),
            'companies.*.exists'                    => trans('messages.validation.company_not_found'),
            'languages.prohibited'                  => trans('messages.validation.languages_prohibited_for_sql'),
            'languages.*.language_id.exists'        => trans('messages.validation.language_not_found'),
            'languages.*.language_id.distinct'      => trans('messages.validation.language_duplicate'),
            'languages.*.driver_code.required'      => trans('messages.validation.driver_code_required'),
            'languages.*.driver_code.prohibited'    => trans('messages.validation.driver_code_prohibited_for_cp'),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $type = $this->resolvedQuestionType();
            $languages = $this->input('languages', []);

            if (! in_array($type, ['cp', 'oop'], true) || empty($languages)) {
                return;
            }

            $ids = collect($languages)->pluck('language_id')->filter()->all();
            $invalid = Language::whereIn('id', $ids)
                ->whereNotIn('applicable_to', [$type, 'both'])
                ->pluck('id');

            foreach ($invalid as $id) {
                $validator->errors()->add(
                    'languages',
                    trans('messages.validation.language_not_applicable', ['id' => $id, 'type' => $type])
                );
            }
        });
    }
}
