<?php

namespace App\Http\Resources;

use App\Enums\ProviderApplicationStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProviderApplicationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'status' => $this->status instanceof ProviderApplicationStatus
                ? $this->status->value
                : (string) $this->status,
            'headline' => $this->headline,
            'biography' => $this->biography,
            'hour_price' => (float) $this->hour_price,
            'currency' => (string) $this->currency,
            'timezone' => (string) $this->timezone,
            'years_experience' => $this->years_experience === null
                ? null
                : (int) $this->years_experience,
            'is_active' => (bool) $this->is_active,
            'phone_number' => $this->phone_number,
            'country_id' => $this->country_id === null ? null : (int) $this->country_id,
            'category_ids' => array_map('intval', $this->category_ids ?? []),
            'rejection_note' => $this->rejection_note,
            'reviewed_at' => $this->reviewed_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
