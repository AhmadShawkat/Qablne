<?php

namespace App\Http\Resources;

use App\Enums\AppointmentStatus;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AppointmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $startsAt = $this->starts_at
            ?? CarbonImmutable::parse($this->date->format('Y-m-d').' '.$this->start_time, 'UTC');
        $endsAt = $this->ends_at
            ?? CarbonImmutable::parse($this->date->format('Y-m-d').' '.$this->end_time, 'UTC');

        return [
            'id' => (int) $this->id,
            'provider' => [
                'id' => (int) $this->provider->id,
                'user' => [
                    'id' => (int) $this->provider->user->id,
                    'name' => (string) $this->provider->user->name,
                ],
            ],
            'student' => [
                'id' => (int) $this->student->id,
                'name' => (string) $this->student->name,
            ],
            'starts_at' => $startsAt->utc()->format('Y-m-d\TH:i:s\Z'),
            'ends_at' => $endsAt->utc()->format('Y-m-d\TH:i:s\Z'),
            'duration_minutes' => $this->getDurationMinutes(),
            'provider_timezone' => (string) $this->provider->timezone,
            'status' => $this->status instanceof AppointmentStatus
                ? $this->status->value
                : (string) $this->status,
            'notes' => $this->notes,
            'meeting_link' => $this->when(
                $this->canViewMeetingLink($request->user()),
                $this->meeting_link
            ),
            'price_at_booking' => (float) $this->price_at_booking,
            'total_price' => round($this->getTotalCost(), 2),
            'currency' => (string) $this->currency,
            'payment_confirmed' => (bool) $this->payment_confirmed,
            'cancelled_by' => $this->cancelled_by === null ? null : (int) $this->cancelled_by,
            'cancellation_note' => $this->cancellation_note,
        ];
    }

    private function canViewMeetingLink(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $user->isAdmin()
            || $this->student_id === $user->id
            || ($user->isProvider() && $user->provider?->id === $this->provider_id);
    }
}
