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
            'provider_id' => ['required', 'exists:providers,id'],
            'date'        => ['required', 'date'],
            'start_time'  => ['required', 'date_format:H:i'],
            'end_time'    => ['required', 'date_format:H:i', 'after:start_time'],
            'notes'       => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        $model = trans('models.appointment');
        return [
            'provider_id.required' => trans('messages.validation.provider_id_required', ['model' => $model]),
            'provider_id.exists'   => trans('messages.validation.provider_id_exists', ['model' => $model]),
            'date.required'        => trans('messages.validation.date_required', ['model' => $model]),
            'date.date'            => trans('messages.validation.date_date', ['model' => $model]),
            'start_time.required'  => trans('messages.validation.start_time_required', ['model' => $model]),
            'start_time.date_format' => trans('messages.validation.start_time_format', ['model' => $model]),
            'end_time.required'    => trans('messages.validation.end_time_required', ['model' => $model]),
            'end_time.date_format' => trans('messages.validation.end_time_format', ['model' => $model]),
            'end_time.after'       => trans('messages.validation.end_time_after', ['model' => $model]),
            'notes.max'            => trans('messages.validation.notes_max', ['model' => $model]),
        ];
    }
}
