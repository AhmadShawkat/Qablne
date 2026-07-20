<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateQuestionTagRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $questionTag = $this->route('questionTag');

        return [
            'question_id' => ['required', 'integer', 'exists:questions,id'],
            'tag_id' => [
                'required',
                'integer',
                'exists:tags,id',
                Rule::unique('question_tag', 'tag_id')
                    ->where('question_id', $this->question_id)
                    ->ignore($questionTag?->id),
            ],
        ];
    }

    public function messages(): array
    {
        $model = trans('models.question_tag');
        return [
            'question_id.required' => trans('messages.validation.question_id_required', ['model' => $model]),
            'question_id.exists'   => trans('messages.validation.question_id_exists', ['model' => $model]),
            'tag_id.required'      => trans('messages.validation.tag_id_required', ['model' => $model]),
            'tag_id.exists'        => trans('messages.validation.tag_id_exists', ['model' => $model]),
            'tag_id.unique'        => trans('messages.validation.tag_unique_for_question', ['model' => $model]),
        ];
    }
}
