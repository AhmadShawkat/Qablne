<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProviderAvailabilityResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'is_recurring' => (bool) $this->is_recurring,
            'day_of_week' => $this->day_of_week === null ? null : (int) $this->day_of_week,
            'specific_date' => $this->specific_date?->format('Y-m-d'),
            'start_time' => substr((string) $this->start_time, 0, 5),
            'end_time' => substr((string) $this->end_time, 0, 5),
            'slot_duration_minutes' => (int) $this->slot_duration_minutes,
            'timezone' => (string) $this->provider->timezone,
        ];
    }
}
