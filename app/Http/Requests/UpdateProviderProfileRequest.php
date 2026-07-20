<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProviderProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Authorization is handled in the controller/policy
    }

    public function rules(): array
    {
        return [
            'hour_price'       => ['required', 'numeric', 'min:0'],
            'currency'         => ['required', 'string', 'size:3'],
            'phone_number'     => ['required', 'string', 'max:20'],
            'years_experience' => ['nullable', 'integer', 'min:0'],
            'is_active'        => ['boolean'],
        ];
    }

    public function messages(): array
    {
        $model = trans('models.provider');

        return [
            'hour_price.required'       => trans('messages.validation.hour_price_required', ['model' => $model]),
            'hour_price.numeric'        => trans('messages.validation.hour_price_numeric',  ['model' => $model]),
            'hour_price.min'            => trans('messages.validation.hour_price_min',      ['model' => $model]),
            'currency.required'         => trans('messages.validation.currency_required',   ['model' => $model]),
            'currency.size'             => trans('messages.validation.currency_size',       ['model' => $model]),
            'phone_number.required'     => trans('messages.validation.phone_number_required', ['model' => $model]),
            'phone_number.string'       => trans('messages.validation.phone_number_string',   ['model' => $model]),
            'phone_number.max'          => trans('messages.validation.phone_number_max',      ['model' => $model]),
            'years_experience.integer'  => trans('messages.validation.years_experience_integer', ['model' => $model]),
            'years_experience.min'      => trans('messages.validation.years_experience_min',     ['model' => $model]),
            'is_active.boolean'         => trans('messages.validation.is_active_boolean', ['model' => $model]),
        ];
    }
}
