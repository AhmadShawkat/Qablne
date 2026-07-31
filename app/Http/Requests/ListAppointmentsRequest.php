<?php

namespace App\Http\Requests;

use App\Enums\AppointmentStatus;
use Illuminate\Validation\Rule;

class ListAppointmentsRequest extends PaginatedListRequest
{
    protected function modelTranslationKey(): string
    {
        return 'appointment';
    }

    public function rules(): array
    {
        $rules = $this->paginatedListRules();
        unset($rules['search']);

        return array_merge($rules, [
            'status' => ['sometimes', 'string', Rule::enum(AppointmentStatus::class)],
        ]);
    }

    public function messages(): array
    {
        $messages = $this->paginatedListMessages();
        unset($messages['search.string']);

        return array_merge($messages, [
            'status.string' => trans('appointments.validation.appointment_status_string', [
                'model' => trans('models.appointment'),
            ]),
            'status.Illuminate\Validation\Rules\Enum' => trans('appointments.validation.appointment_status_enum', [
                'model' => trans('models.appointment'),
            ]),
        ]);
    }
}
