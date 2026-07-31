<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'meeting_link' => ['required', 'url'],
        ];
    }

    public function messages(): array
    {
        $model = trans('models.appointment');

        return [
            'meeting_link.required' => trans('appointments.validation.meeting_link_required', ['model' => $model]),
            'meeting_link.url' => trans('appointments.validation.meeting_link_url', ['model' => $model]),
        ];
    }
}
