<?php

namespace App\Http\Requests;

use App\Enums\QuestionsType;
use App\Models\Language;
use App\Services\LanguageService;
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
        $usesAllowedLanguages = $this->has('allowed_languages');

        return [
            'title' => ['sometimes', 'string', 'max:255', Rule::unique('questions', 'title')->ignore($questionId)],
            'question_type' => ['sometimes', 'string', 'in:cp,oop,sql'],
            'statement' => ['sometimes', 'string'],
            'constraints' => ['nullable', 'string'],
            'input_format' => [
                Rule::requiredIf($this->isTransitioningTo('cp')),
                Rule::prohibitedIf($type !== 'cp'),
                'string',
            ],
            'output_format' => [
                Rule::requiredIf($this->isTransitioningTo('cp')),
                Rule::prohibitedIf($type !== 'cp'),
                'string',
            ],
            'schema_sql' => [
                Rule::requiredIf($this->isTransitioningTo('sql')),
                Rule::prohibitedIf(in_array($type, ['cp', 'oop'], true)),
                'string',
            ],
            'is_ordered' => ['sometimes', 'boolean'],
            'time_limit_ms' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'memory_limit_mb' => ['nullable', 'integer', 'min:1', 'max:1024'],
            'difficulty' => ['sometimes', 'string', 'in:easy,medium,hard'],
            'visibility' => ['sometimes', 'string', 'in:public,private'],
            'source_url' => ['sometimes', 'nullable', 'url', 'max:500'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['exists:tags,id'],
            'companies' => ['nullable', 'array'],
            'companies.*' => ['exists:companies,id'],

            'allowed_languages' => [
                Rule::requiredIf(
                    $requiresLanguages
                    && ! $this->has('languages')
                ),
                Rule::prohibitedIf($type === 'sql'),
                'array',
                'min:1',
                'prohibits:languages',
            ],
            'allowed_languages.*' => [
                'required',
                'string',
                'max:30',
                'distinct',
                Rule::in($this->latestActiveLanguageValues()),
            ],
            'language_driver_codes' => [
                Rule::requiredIf($type === 'oop' && $usesAllowedLanguages),
                Rule::prohibitedIf($type !== 'oop'),
                'array',
            ],
            'language_driver_codes.*' => ['required', 'string'],
            'languages' => [
                Rule::requiredIf($requiresLanguages && ! $usesAllowedLanguages),
                Rule::prohibitedIf($type === 'sql'),
                'array',
                'min:1',
                'prohibits:allowed_languages',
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
            'languages.*.starter_code' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.unique' => trans('messages.validation.title_unique', ['model' => trans('models.question')]),
            'question_type.in' => trans('messages.validation.question_type_in', ['model' => trans('models.question')]),
            'input_format.required' => trans('messages.validation.input_format_required'),
            'input_format.prohibited' => trans('messages.validation.input_format_prohibited'),
            'output_format.required' => trans('messages.validation.output_format_required'),
            'output_format.prohibited' => trans('messages.validation.output_format_prohibited'),
            'difficulty.in' => trans('messages.validation.difficulty_in', ['model' => trans('models.question')]),
            'visibility.in' => trans('messages.validation.question_visibility_in', ['model' => trans('models.question')]),
            'source_url.url' => trans('messages.validation.question_source_url_url', ['model' => trans('models.question')]),
            'source_url.max' => trans('messages.validation.question_source_url_max', ['model' => trans('models.question')]),
            'tags.*.exists' => trans('messages.validation.tag_not_found'),
            'companies.*.exists' => trans('messages.validation.company_not_found'),
            'languages.prohibited' => trans('messages.validation.languages_prohibited_for_sql'),
            'allowed_languages.required' => trans('messages.validation.languages_required'),
            'allowed_languages.prohibited' => trans('messages.validation.languages_prohibited_for_sql'),
            'allowed_languages.*.in' => trans('messages.validation.language_not_found'),
            'allowed_languages.*.distinct' => trans('messages.validation.language_duplicate'),
            'languages.*.language_id.exists' => trans('messages.validation.language_not_found'),
            'languages.*.language_id.distinct' => trans('messages.validation.language_duplicate'),
            'languages.*.driver_code.required' => trans('messages.validation.driver_code_required'),
            'languages.*.driver_code.prohibited' => trans('messages.validation.driver_code_prohibited_for_cp'),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $type = $this->resolvedQuestionType();
            $allowedLanguages = $this->input('allowed_languages');

            if (is_array($allowedLanguages)) {
                $latestLanguages = app(LanguageService::class)
                    ->getLatestActive()
                    ->keyBy('piston_language');

                foreach ($allowedLanguages as $value) {
                    $language = is_string($value)
                        ? $latestLanguages->get($value)
                        : null;

                    if ($language !== null
                        && ! in_array($language->applicable_to->value, [$type, 'both'], true)) {
                        $validator->errors()->add(
                            'allowed_languages',
                            trans('messages.validation.language_not_applicable', [
                                'id' => $value,
                                'type' => $type,
                            ])
                        );
                    }
                }

                if ($type === 'oop') {
                    $driverCodes = $this->input('language_driver_codes', []);

                    if (! is_array($driverCodes)) {
                        return;
                    }

                    foreach ($allowedLanguages as $value) {
                        if (is_string($value) && ! array_key_exists($value, $driverCodes)) {
                            $validator->errors()->add(
                                "language_driver_codes.{$value}",
                                trans('messages.validation.driver_code_required')
                            );
                        }
                    }
                }

                return;
            }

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

    /**
     * @return array<int, string>
     */
    private function latestActiveLanguageValues(): array
    {
        return app(LanguageService::class)
            ->getLatestActive()
            ->pluck('piston_language')
            ->all();
    }
}
