<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CancelAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cancellation_note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        $model = trans('models.appointment');

        return [
            'cancellation_note.max' => trans('appointments.validation.cancellation_note_max', ['model' => $model]),
        ];
    }
}
