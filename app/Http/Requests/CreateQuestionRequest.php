<?php

namespace App\Http\Requests;

use App\Models\Language;
use App\Services\LanguageService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CreateQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // authorization is done in the Policy
    }

    public function rules(): array
    {
        $type = $this->input('question_type');
        $usesAllowedLanguages = $this->has('allowed_languages');

        return [
            'title' => ['required', 'string', 'max:255', 'unique:questions,title'],
            'question_type' => ['required', 'string', 'in:cp,oop,sql'],
            'statement' => ['required', 'string'],
            'constraints' => ['nullable', 'string'],
            'input_format' => [
                Rule::requiredIf($type === 'cp'),
                Rule::prohibitedIf($type !== 'cp'),
                'string',
            ],
            'output_format' => [
                Rule::requiredIf($type === 'cp'),
                Rule::prohibitedIf($type !== 'cp'),
                'string',
            ],
            'schema_sql' => [
                Rule::requiredIf($type === 'sql'),
                Rule::prohibitedIf(in_array($type, ['cp', 'oop'], true)),
                'string',
            ],
            // SQL only: require exact row order (ORDER BY problems). Ignored elsewhere.
            'is_ordered' => ['sometimes', 'boolean'],
            'time_limit_ms' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'memory_limit_mb' => ['nullable', 'integer', 'min:1', 'max:1024'],
            'difficulty' => ['required', 'string', 'in:easy,medium,hard'],
            // Optional; defaults to public at the database level when omitted.
            'visibility' => ['sometimes', 'string', 'in:public,private'],
            'source_url' => ['nullable', 'url', 'max:500'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['exists:tags,id'],
            'companies' => ['nullable', 'array'],
            'companies.*' => ['exists:companies,id'],

            // sql is implicitly sqlite3 (see schema doc) — languages only apply to cp/oop
            'allowed_languages' => [
                Rule::requiredIf(
                    in_array($type, ['cp', 'oop'], true)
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
                Rule::requiredIf(
                    in_array($type, ['cp', 'oop'], true)
                    && ! $usesAllowedLanguages
                ),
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
            // oop: driver_code is the harness written for that specific language
            // cp: no driver needed at all, judged on raw stdout
            'languages.*.driver_code' => [
                Rule::requiredIf($type === 'oop'),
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
            'title.required' => trans('messages.validation.title_required', ['model' => trans('models.question')]),
            'title.unique' => trans('messages.validation.title_unique', ['model' => trans('models.question')]),
            'question_type.required' => trans('messages.validation.question_type_required', ['model' => trans('models.question')]),
            'question_type.in' => trans('messages.validation.question_type_in', ['model' => trans('models.question')]),
            'statement.required' => trans('messages.validation.statement_required', ['model' => trans('models.question')]),
            'input_format.required' => trans('messages.validation.input_format_required'),
            'input_format.prohibited' => trans('messages.validation.input_format_prohibited'),
            'output_format.required' => trans('messages.validation.output_format_required'),
            'output_format.prohibited' => trans('messages.validation.output_format_prohibited'),
            'difficulty.required' => trans('messages.validation.difficulty_required', ['model' => trans('models.question')]),
            'difficulty.in' => trans('messages.validation.difficulty_in', ['model' => trans('models.question')]),
            'visibility.in' => trans('messages.validation.question_visibility_in', ['model' => trans('models.question')]),
            'source_url.url' => trans('messages.validation.question_source_url_url', ['model' => trans('models.question')]),
            'source_url.max' => trans('messages.validation.question_source_url_max', ['model' => trans('models.question')]),
            'tags.*.exists' => trans('messages.validation.tag_not_found'),
            'companies.*.exists' => trans('messages.validation.company_not_found'),
            'languages.required' => trans('messages.validation.languages_required'),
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
            $type = $this->input('question_type');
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

            // Confirm each selected language is actually usable for this question_type
            // (a language marked applicable_to='oop' can't be picked for a cp question)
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
