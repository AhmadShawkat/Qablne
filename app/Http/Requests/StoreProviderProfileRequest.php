<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class StoreProviderProfileRequest extends UpdateProviderProfileRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['phone_number'][] = Rule::unique('providers', 'phone_number');

        return $rules;
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'phone_number.unique' => trans('providers.validation.phone_number_unique', [
                'model' => trans('models.provider'),
            ]),
        ];
    }
}