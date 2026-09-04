<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DashboardProgressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        // tz defines where each calendar day boundary falls for the streak and
        // contribution calendar. Optional; the service defaults to UTC when absent.
        return [
            'tz' => ['sometimes', 'nullable', 'timezone'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tz.timezone' => trans('messages.validation.timezone_invalid'),
        ];
    }

    /**
     * Resolve the effective timezone, defaulting to UTC.
     */
    public function timezone(): string
    {
        $tz = $this->query('tz');

        return is_string($tz) && $tz !== '' ? $tz : 'UTC';
    }
}
