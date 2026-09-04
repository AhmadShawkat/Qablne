<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProviderSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'user' => $this->whenLoaded('user', fn () => [
                'id' => (int) $this->user->id,
                'name' => (string) $this->user->name,
            ]),
            'headline' => $this->headline,
            'photo_path' => $this->whenLoaded('user', fn () => $this->user->profile?->photo_path),
            'country' => $this->whenLoaded(
                'country',
                fn () => $this->country_id === null ? null : [
                    'id' => (int) $this->country->id,
                    'name' => (string) $this->country->name,
                    'iso_code' => (string) $this->country->iso_code,
                ]
            ),
            'categories' => $this->whenLoaded(
                'categories',
                fn () => $this->categories
                    ->map(fn ($category) => [
                        'id' => (int) $category->id,
                        'name' => (string) $category->name,
                    ])
                    ->values()
                    ->all(),
                []
            ),
            'hour_price' => (float) $this->hour_price,
            'currency' => (string) $this->currency,
            'years_experience' => $this->years_experience === null
                ? null
                : (int) $this->years_experience,
            'timezone' => (string) $this->timezone,
            'is_active' => (bool) $this->is_active,
            'average_rating' => $this->reviews_avg_rating === null
                ? null
                : round((float) $this->reviews_avg_rating, 1),
            'reviews_count' => (int) ($this->reviews_count ?? 0),
        ];
    }
}
