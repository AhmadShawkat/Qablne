<?php

namespace App\Http\Requests;

use App\Services\ProviderAvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AddAvailabilityRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->exists('slot_duration_minutes')) {
            $this->merge([
                'slot_duration_minutes' => ProviderAvailabilityService::DEFAULT_SLOT_MINUTES,
            ]);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'is_recurring' => ['required', 'boolean'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'slot_duration_minutes' => [
                'required',
                'integer',
                Rule::in(ProviderAvailabilityService::SUPPORTED_SLOT_MINUTES),
            ],
            'day_of_week' => [
                'required_if:is_recurring,true',
                'prohibited_if:is_recurring,false',
                'integer',
                'between:0,6',
            ],
            'specific_date' => [
                'required_if:is_recurring,false',
                'prohibited_if:is_recurring,true',
                'date_format:Y-m-d',
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny([
                    'start_time',
                    'end_time',
                    'slot_duration_minutes',
                ])) {
                    return;
                }

                $start = CarbonImmutable::createFromFormat('H:i', (string) $this->input('start_time'));
                $end = CarbonImmutable::createFromFormat('H:i', (string) $this->input('end_time'));

                if ($start->diffInMinutes($end) < (int) $this->input('slot_duration_minutes')) {
                    $validator->errors()->add(
                        'end_time',
                        trans('availability.validation.window_too_short')
                    );
                }
            },
            function (Validator $validator): void {
                if ($this->boolean('is_recurring')
                    || ! $this->filled('specific_date')
                    || $validator->errors()->has('specific_date')) {
                    return;
                }

                $provider = $this->user()?->provider;
                if (! $provider) {
                    return;
                }

                $specificDate = CarbonImmutable::createFromFormat(
                    'Y-m-d',
                    (string) $this->input('specific_date'),
                    $provider->timezone
                )->startOfDay();

                if ($specificDate->lessThanOrEqualTo(CarbonImmutable::now($provider->timezone)->startOfDay())) {
                    $validator->errors()->add(
                        'specific_date',
                        trans('availability.validation.specific_date_future', [
                            'model' => trans('models.provider_availability'),
                        ])
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        $model = trans('models.provider_availability');

        return [
            'is_recurring.required' => trans('availability.validation.is_recurring_required', ['model' => $model]),
            'is_recurring.boolean' => trans('availability.validation.is_recurring_boolean', ['model' => $model]),
            'start_time.required' => trans('availability.validation.start_time_required', ['model' => $model]),
            'start_time.date_format' => trans('availability.validation.start_time_date_format', ['model' => $model]),
            'end_time.required' => trans('availability.validation.end_time_required', ['model' => $model]),
            'end_time.date_format' => trans('availability.validation.end_time_date_format', ['model' => $model]),
            'end_time.after' => trans('availability.validation.end_time_after', ['model' => $model]),
            'slot_duration_minutes.required' => trans('availability.validation.slot_duration_required', ['model' => $model]),
            'slot_duration_minutes.integer' => trans('availability.validation.slot_duration_integer', ['model' => $model]),
            'slot_duration_minutes.in' => trans('availability.validation.slot_duration_in', ['model' => $model]),
            'day_of_week.required_if' => trans('availability.validation.day_of_week_required_if', ['model' => $model]),
            'day_of_week.prohibited_if' => trans('availability.validation.day_of_week_prohibited_if', ['model' => $model]),
            'day_of_week.integer' => trans('availability.validation.day_of_week_integer', ['model' => $model]),
            'day_of_week.between' => trans('availability.validation.day_of_week_between', ['model' => $model]),
            'specific_date.required_if' => trans('availability.validation.specific_date_required_if', ['model' => $model]),
            'specific_date.prohibited_if' => trans('availability.validation.specific_date_prohibited_if', ['model' => $model]),
            'specific_date.date_format' => trans('availability.validation.specific_date_format', ['model' => $model]),
        ];
    }
}
