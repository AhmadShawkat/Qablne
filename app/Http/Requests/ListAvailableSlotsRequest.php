<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ListAvailableSlotsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'from_date' => ['required', 'date_format:Y-m-d'],
            'to_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:from_date'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['from_date', 'to_date'])) {
                    return;
                }

                $timezone = $this->route('provider')->timezone;
                $today = CarbonImmutable::now($timezone)->startOfDay();
                $from = CarbonImmutable::createFromFormat(
                    'Y-m-d',
                    (string) $this->string('from_date'),
                    $timezone
                )->startOfDay();
                $to = CarbonImmutable::createFromFormat(
                    'Y-m-d',
                    (string) $this->string('to_date'),
                    $timezone
                )->startOfDay();

                if ($from->lessThan($today)) {
                    $validator->errors()->add(
                        'from_date',
                        trans('availability.validation.available_slots_from_date_future')
                    );
                }

                if ($to->greaterThan($today->addDays(60))) {
                    $validator->errors()->add(
                        'to_date',
                        trans('availability.validation.available_slots_to_date_range')
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        $model = trans('models.provider_availability');

        return [
            'from_date.required' => trans('availability.validation.from_date_required', ['model' => $model]),
            'from_date.date_format' => trans('availability.validation.from_date_format', ['model' => $model]),
            'to_date.required' => trans('availability.validation.to_date_required', ['model' => $model]),
            'to_date.date_format' => trans('availability.validation.to_date_format', ['model' => $model]),
            'to_date.after_or_equal' => trans('availability.validation.to_date_after_or_equal', ['model' => $model]),
        ];
    }
}
