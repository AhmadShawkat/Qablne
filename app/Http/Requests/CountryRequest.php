<?php

namespace App\Http\Requests;

use App\Models\Country;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class CountryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $name = $this->input('name');
        $isoCode = $this->input('iso_code');
        $dialCode = $this->input('dial_code');

        $this->merge([
            'name' => is_string($name) ? trim($name) : $name,
            'iso_code' => is_string($isoCode) ? strtoupper(trim($isoCode)) : $isoCode,
            'dial_code' => is_string($dialCode) ? trim($dialCode) : $dialCode,
        ]);
    }

    public function rules(): array
    {
        $country = $this->route('country');

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('countries', 'name')->ignore(
                    $country instanceof Country ? $country : null
                ),
            ],
            'iso_code' => [
                'required',
                'string',
                'size:2',
                'regex:/^[A-Z]{2}$/',
                Rule::unique('countries', 'iso_code')->ignore(
                    $country instanceof Country ? $country : null
                ),
            ],
            'dial_code' => [
                'required',
                'string',
                'max:6',
                'regex:/^\+[0-9]{1,5}$/',
            ],
        ];
    }

    public function messages(): array
    {
        $model = trans('models.country');

        return [
            'name.required' => trans('messages.validation.name_required', ['model' => $model]),
            'name.string' => trans('messages.validation.name_string', ['model' => $model]),
            'name.max' => trans('countries.validation.name_max', ['model' => $model]),
            'name.unique' => trans('messages.validation.name_unique', ['model' => $model]),
            'iso_code.required' => trans('countries.validation.iso_code_required', ['model' => $model]),
            'iso_code.string' => trans('countries.validation.iso_code_string', ['model' => $model]),
            'iso_code.size' => trans('countries.validation.iso_code_size', ['model' => $model]),
            'iso_code.regex' => trans('countries.validation.iso_code_format', ['model' => $model]),
            'iso_code.unique' => trans('countries.validation.iso_code_unique', ['model' => $model]),
            'dial_code.required' => trans('countries.validation.dial_code_required', ['model' => $model]),
            'dial_code.string' => trans('countries.validation.dial_code_string', ['model' => $model]),
            'dial_code.max' => trans('countries.validation.dial_code_max', ['model' => $model]),
            'dial_code.regex' => trans('countries.validation.dial_code_format', ['model' => $model]),
        ];
    }
}
