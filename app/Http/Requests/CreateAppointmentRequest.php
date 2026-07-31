<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'provider_id' => ['required', 'integer', 'exists:providers,id'],
            'starts_at' => [
                'required',
                'string',
                'date',
                'regex:/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:Z|[+-]\d{2}:\d{2})$/',
            ],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        $model = trans('models.appointment');

        return [
            'provider_id.required' => trans('appointments.validation.provider_id_required', ['model' => $model]),
            'provider_id.integer' => trans('appointments.validation.provider_id_integer', ['model' => $model]),
            'provider_id.exists' => trans('appointments.validation.provider_id_exists', ['model' => $model]),
            'starts_at.required' => trans('appointments.validation.starts_at_required', ['model' => $model]),
            'starts_at.string' => trans('appointments.validation.starts_at_string', ['model' => $model]),
            'starts_at.date' => trans('appointments.validation.starts_at_date', ['model' => $model]),
            'starts_at.regex' => trans('appointments.validation.starts_at_iso8601', ['model' => $model]),
            'notes.string' => trans('appointments.validation.notes_string', ['model' => $model]),
            'notes.max' => trans('appointments.validation.notes_max', ['model' => $model]),
        ];
    }
}
