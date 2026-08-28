<?php

namespace App\Http\Requests;

use App\Models\Language;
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

        return [
            'title'           => ['required', 'string', 'max:255', 'unique:questions,title'],
            'question_type'   => ['required', 'string', 'in:cp,oop,sql'],
            'statement'       => ['required', 'string'],
            'schema_sql' => [
                Rule::requiredIf($type === 'sql'),
                Rule::prohibitedIf(in_array($type, ['cp', 'oop'], true)),
                'string',
            ],
            'time_limit_ms'   => ['nullable', 'integer', 'min:1', 'max:10000'],
            'memory_limit_mb' => ['nullable', 'integer', 'min:1', 'max:1024'],
            'difficulty'      => ['required', 'string', 'in:easy,medium,hard'],
            'tags'            => ['nullable', 'array'],
            'tags.*'          => ['exists:tags,id'],
            'companies'       => ['nullable', 'array'],
            'companies.*'     => ['exists:companies,id'],

            // sql is implicitly sqlite3 (see schema doc) — languages only apply to cp/oop
            'languages' => [
                Rule::requiredIf(in_array($type, ['cp', 'oop'], true)),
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
            // oop: driver_code is the harness written for that specific language
            // cp: no driver needed at all, judged on raw stdout
            'languages.*.driver_code' => [
                Rule::requiredIf($type === 'oop'),
                Rule::prohibitedIf($type === 'cp'),
                'nullable',
                'string',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'                  => trans('messages.validation.title_required', ['model' => trans('models.question')]),
            'title.unique'                     => trans('messages.validation.title_unique', ['model' => trans('models.question')]),
            'question_type.required'           => trans('messages.validation.question_type_required', ['model' => trans('models.question')]),
            'question_type.in'                 => trans('messages.validation.question_type_in', ['model' => trans('models.question')]),
            'statement.required'               => trans('messages.validation.statement_required', ['model' => trans('models.question')]),
            'difficulty.required'              => trans('messages.validation.difficulty_required', ['model' => trans('models.question')]),
            'difficulty.in'                    => trans('messages.validation.difficulty_in', ['model' => trans('models.question')]),
            'tags.*.exists'                    => trans('messages.validation.tag_not_found'),
            'companies.*.exists'               => trans('messages.validation.company_not_found'),
            'languages.required'               => trans('messages.validation.languages_required'),
            'languages.prohibited'             => trans('messages.validation.languages_prohibited_for_sql'),
            'languages.*.language_id.exists'   => trans('messages.validation.language_not_found'),
            'languages.*.language_id.distinct' => trans('messages.validation.language_duplicate'),
            'languages.*.driver_code.required' => trans('messages.validation.driver_code_required'),
            'languages.*.driver_code.prohibited' => trans('messages.validation.driver_code_prohibited_for_cp'),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $type = $this->input('question_type');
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
}
