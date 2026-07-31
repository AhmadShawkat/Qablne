<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProviderProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $currency = $this->input('currency');
        $timezone = $this->input('timezone');
        $headline = $this->input('headline');

        $this->merge([
            'currency' => is_string($currency) ? strtoupper(trim($currency)) : $currency,
            'timezone' => is_string($timezone) ? trim($timezone) : $timezone,
            'headline' => is_string($headline) ? trim($headline) : $headline,
        ]);
    }

    public function rules(): array
    {
        return [
            'country_id' => ['required', 'integer', 'exists:countries,id'],
            'category_ids' => ['required', 'array', 'min:1'],
            'category_ids.*' => ['integer', 'distinct', 'exists:categories,id'],
            'headline' => ['nullable', 'string', 'max:160'],
            'biography' => ['nullable', 'string', 'max:500'],
            'hour_price' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'phone_number' => ['required', 'string', 'max:20'],
            'timezone' => ['required', 'string', 'timezone:all'],
            'years_experience' => ['nullable', 'integer', 'min:0', 'max:80'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        $model = trans('models.provider');

        return [
            'country_id.required' => trans('providers.validation.country_id_required', ['model' => $model]),
            'country_id.integer' => trans('providers.validation.country_id_integer', ['model' => $model]),
            'country_id.exists' => trans('providers.validation.country_id_exists', ['model' => $model]),
            'category_ids.required' => trans('providers.validation.category_ids_required', ['model' => $model]),
            'category_ids.array' => trans('providers.validation.category_ids_array', ['model' => $model]),
            'category_ids.min' => trans('providers.validation.category_ids_min', ['model' => $model]),
            'category_ids.*.integer' => trans('providers.validation.category_ids_integer', ['model' => $model]),
            'category_ids.*.distinct' => trans('providers.validation.category_ids_distinct', ['model' => $model]),
            'category_ids.*.exists' => trans('providers.validation.category_ids_exists', ['model' => $model]),
            'headline.string' => trans('providers.validation.headline_string', ['model' => $model]),
            'headline.max' => trans('providers.validation.headline_max', ['model' => $model]),
            'biography.string' => trans('providers.validation.biography_string', ['model' => $model]),
            'biography.max' => trans('providers.validation.biography_max', ['model' => $model]),
            'hour_price.required' => trans('providers.validation.hour_price_required', ['model' => $model]),
            'hour_price.numeric' => trans('providers.validation.hour_price_numeric', ['model' => $model]),
            'hour_price.min' => trans('providers.validation.hour_price_min', ['model' => $model]),
            'currency.required' => trans('providers.validation.currency_required', ['model' => $model]),
            'currency.string' => trans('providers.validation.currency_string', ['model' => $model]),
            'currency.size' => trans('providers.validation.currency_size', ['model' => $model]),
            'phone_number.required' => trans('providers.validation.phone_number_required', ['model' => $model]),
            'phone_number.string' => trans('providers.validation.phone_number_string', ['model' => $model]),
            'phone_number.max' => trans('providers.validation.phone_number_max', ['model' => $model]),
            'timezone.required' => trans('providers.validation.timezone_required', ['model' => $model]),
            'timezone.string' => trans('providers.validation.timezone_string', ['model' => $model]),
            'timezone.timezone' => trans('providers.validation.timezone_valid', ['model' => $model]),
            'years_experience.integer' => trans('providers.validation.years_experience_integer', ['model' => $model]),
            'years_experience.min' => trans('providers.validation.years_experience_min', ['model' => $model]),
            'years_experience.max' => trans('providers.validation.years_experience_max', ['model' => $model]),
            'is_active.boolean' => trans('providers.validation.is_active_boolean', ['model' => $model]),
        ];
    }
}
