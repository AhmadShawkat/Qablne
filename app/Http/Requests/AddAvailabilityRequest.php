<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddAvailabilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Authorization is handled in the Policy
    }

    public function rules(): array
    {
        return [
            'is_recurring'  => ['required', 'boolean'],
            'start_time'    => ['required', 'date_format:H:i'],
            'end_time'      => ['required', 'date_format:H:i', 'after:start_time'],
            'day_of_week'   => ['required_if:is_recurring,1', 'integer', 'between:0,6'],
            'specific_date' => ['required_if:is_recurring,0', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'is_recurring.required'   => trans('messages.validation.is_recurring_required'),
            'is_recurring.boolean'    => trans('messages.validation.is_recurring_boolean'),
            'start_time.required'     => trans('messages.validation.start_time_required'),
            'start_time.date_format'  => trans('messages.validation.start_time_date_format'),
            'end_time.required'       => trans('messages.validation.end_time_required'),
            'end_time.date_format'    => trans('messages.validation.end_time_date_format'),
            'end_time.after'          => trans('messages.validation.end_time_after'),
            'day_of_week.required_if' => trans('messages.validation.day_of_week_required_if'),
            'day_of_week.integer'     => trans('messages.validation.day_of_week_integer'),
            'day_of_week.between'     => trans('messages.validation.day_of_week_between'),
            'specific_date.required_if' => trans('messages.validation.specific_date_required_if'),
            'specific_date.date'      => trans('messages.validation.specific_date_date'),
        ];
    }
}
