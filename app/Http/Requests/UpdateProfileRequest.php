<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->user()?->id;

        return [
            // `name` is the users-table handle; the controller applies it there and
            // enforces the Jan 1–2 change window. Format/uniqueness are validated
            // here (case-insensitive, self-ignored); the window is a 409, not a 422.
            'name' => [
                'sometimes', 'string', 'min:3', 'max:30', 'regex:/^[A-Za-z0-9_]+$/',
                function (string $attribute, mixed $value, \Closure $fail) use ($userId): void {
                    $exists = User::query()
                        ->whereRaw('LOWER(name) = ?', [strtolower((string) $value)])
                        ->when($userId, fn ($q) => $q->whereKeyNot($userId))
                        ->exists();

                    if ($exists) {
                        $fail(trans('messages.validation.name_unique', ['model' => trans('models.user')]));
                    }
                },
            ],
            'bio' => ['nullable', 'string', 'max:500'],
            'photo_path' => ['nullable', 'string', 'max:500'],
            'linkedin_url' => ['nullable', 'url', 'max:500'],
            'github_url' => ['nullable', 'url', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.regex' => trans('messages.validation.name_format', ['model' => trans('models.user')]),
            'name.min' => trans('messages.validation.name_min', ['model' => trans('models.user')]),
            'name.max' => trans('messages.validation.name_handle_max', ['model' => trans('models.user')]),
            'bio.string' => trans('messages.validation.bio_string', ['model' => trans('models.profile')]),
            'linkedin_url.url' => trans('messages.validation.linkedin_url_url', ['model' => trans('models.profile')]),
            'github_url.url' => trans('messages.validation.github_url_url', ['model' => trans('models.profile')]),
        ];
    }
}
