<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $companyId = $this->route('company');
        return [
            'name' => ['required', 'string', 'max:191', Rule::unique('companies','name')->ignore($companyId)],
            'website' => ['nullable', 'string', 'max:500', 'url'],
            'logo_path' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        $model = trans('models.company');

        return [
            'name.required' => trans('messages.validation.name_required', ['model' => $model]),
            'name.string'   => trans('messages.validation.name_string', ['model' => $model]),
            'name.max'      => trans('messages.validation.name_max', ['model' => $model]),
            'name.unique'   => trans('messages.validation.name_unique', ['model' => $model]),

            'website.url'   => trans('messages.validation.website_url', ['model' => $model]),
            'website.max'   => trans('messages.validation.website_max', ['model' => $model]),
            'logo_path.string' => trans('messages.validation.logo_path_string', ['model' => $model]),
            'logo_path.max' => trans('messages.validation.logo_path_max', ['model' => $model]),
        ];
    }
}
