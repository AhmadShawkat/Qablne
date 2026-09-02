<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Provider;
use App\Models\ProviderAvailability;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Collection;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ProviderAvailabilityService
{
    public const DEFAULT_SLOT_MINUTES = 60;

    public const SUPPORTED_SLOT_MINUTES = [30, 60, 90];

    public const BOOKING_RANGE_DAYS = 60;

    public function getRules(Provider $provider): Collection
    {
        return ProviderAvailability::query()
            ->where('provider_id', $provider->id)
            ->with('provider:id,timezone')
            ->orderByDesc('is_recurring')
            ->orderBy('day_of_week')
            ->orderBy('specific_date')
            ->orderBy('start_time')
            ->orderBy('id')
            ->get();
    }

    public function create(Provider $provider, array $data): ProviderAvailability
    {
        $isRecurring = (bool) $data['is_recurring'];
        $startTime = CarbonImmutable::createFromFormat('H:i', $data['start_time'])->format('H:i:s');
        $endTime = CarbonImmutable::createFromFormat('H:i', $data['end_time'])->format('H:i:s');

        $data['provider_id'] = $provider->id;
        $data['is_recurring'] = $isRecurring;
        $data['start_time'] = $startTime;
        $data['end_time'] = $endTime;
        $data['slot_duration_minutes'] = (int) ($data['slot_duration_minutes'] ?? self::DEFAULT_SLOT_MINUTES);
        $data['day_of_week'] = $isRecurring ? (int) $data['day_of_week'] : null;
        $data['specific_date'] = $isRecurring ? null : $data['specific_date'];

        $potentialOverlaps = ProviderAvailability::query()
            ->where('provider_id', $provider->id)
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->get(['is_recurring', 'day_of_week', 'specific_date']); // Memory optimization

        if ($potentialOverlaps->isNotEmpty()) {
            $today = CarbonImmutable::now($provider->timezone)->startOfDay();
            $targetDayOfWeek = $isRecurring
                ? $data['day_of_week']
                : CarbonImmutable::parse($data['specific_date'], $provider->timezone)->dayOfWeek;

            $overlaps = $potentialOverlaps->contains(function (ProviderAvailability $existing) use (
                $isRecurring, $data, $targetDayOfWeek, $today
            ): bool {
                if ($isRecurring && $existing->is_recurring) {
                    return $existing->day_of_week === $data['day_of_week'];
                }
                if (! $isRecurring && ! $existing->is_recurring) {
                    return $existing->specific_date?->format('Y-m-d') === $data['specific_date'];
                }
                if (! $isRecurring) {
                    return $targetDayOfWeek === $existing->day_of_week;
                }
                if (! $existing->specific_date) {
                    return false;
                }

                return $existing->specific_date->greaterThan($today)
                    && $existing->specific_date->dayOfWeek === $data['day_of_week'];
            });

            if ($overlaps) {
                throw new HttpException(409, trans('availability.errors.availability_overlaps'));
            }
        }

        return ProviderAvailability::create($data)->load('provider:id,timezone');
    }

    public function delete(ProviderAvailability $availability): bool
    {
        return $availability->delete();
    }

    /** @return array<int, array<string, int|string>> */
    public function getAvailableSlots(Provider $provider, string $fromDate, string $toDate): array
    {
        if (! $provider->is_active) {
            throw new HttpException(409, trans('availability.errors.provider_inactive'));
        }

        $timezone = $provider->timezone;
        $tz = new DateTimeZone($timezone);
        // Using Carbon to respect Laravel's mocked test clock, returning as int
        $nowUtcTimestamp = CarbonImmutable::now('UTC')->getTimestamp();

        $rules = ProviderAvailability::query()
            ->where('provider_id', $provider->id)
            ->where(function ($query) use ($fromDate, $toDate) {
                $query->where('is_recurring', true)
                    ->orWhere(function ($query) use ($fromDate, $toDate) {
                        $query->where('is_recurring', false)
                            ->whereBetween('specific_date', [$fromDate, $toDate]);
                    });
            })
            ->orderBy('start_time') // Ordered at DB level
            ->get([
                'is_recurring',
                'day_of_week',
                'specific_date',
                'start_time',
                'end_time',
                'slot_duration_minutes',
            ]);

        $recurringRules = array_fill(0, 7, []);
        $specificRules = [];

        foreach ($rules as $rule) {
            $ruleData = [
                'start_time' => substr($rule->start_time, 0, 5),
                'end_time' => substr($rule->end_time, 0, 5),
                'duration_minutes' => (int) $rule->slot_duration_minutes,
            ];

            if ($rule->is_recurring) {
                $recurringRules[$rule->day_of_week][] = $ruleData;
            } else {
                $specificRules[$rule->specific_date->format('Y-m-d')][] = $ruleData;
            }
        }

        $toEnd = CarbonImmutable::createFromFormat('Y-m-d', $toDate, $tz)->endOfDay()->utc();
        $fromStart = CarbonImmutable::createFromFormat('Y-m-d', $fromDate, $tz)->startOfDay()->utc();

        $blockedAppointments = Appointment::query()
            ->where('provider_id', $provider->id)
            ->whereIn('status', [AppointmentStatus::Pending->value, AppointmentStatus::Confirmed->value])
            ->whereNotNull('starts_at')
            ->where('starts_at', '<', $toEnd)
            ->where('ends_at', '>', $fromStart)
            ->get(['starts_at', 'ends_at'])
            ->map(fn (Appointment $appointment) => [
                'start' => $appointment->starts_at->getTimestamp(),
                'end' => $appointment->ends_at->getTimestamp(),
            ])
            ->all();

        $slots = [];

        $currentDate = CarbonImmutable::createFromFormat('Y-m-d', $fromDate, $tz)->startOfDay();
        $endDate = CarbonImmutable::createFromFormat('Y-m-d', $toDate, $tz)->startOfDay();

        while ($currentDate->lessThanOrEqualTo($endDate)) {
            $localDate = $currentDate->format('Y-m-d');
            $dayOfWeek = $currentDate->dayOfWeek;

            // Merge rules allowing both recurring and one-time on the same day
            $dayRules = array_merge(
                $recurringRules[$dayOfWeek],
                $specificRules[$localDate] ?? []
            );

            // Sort to preserve chronological endpoint contract if there are mixed rules
            if (count($dayRules) > 1) {
                usort($dayRules, fn ($a, $b) => $a['start_time'] <=> $b['start_time']);
            }

            foreach ($dayRules as $rule) {
                foreach ($this->buildRuleSlots($localDate, $rule, $tz) as $candidate) {
                    if ($candidate['start'] <= $nowUtcTimestamp
                        || $this->overlapsAny($candidate, $blockedAppointments)) {
                        continue;
                    }

                    $slots[] = $this->formatSlot($candidate, $tz, $timezone);
                }
            }

            $currentDate = $currentDate->addDay();
        }

        usort($slots, fn (array $left, array $right): int => $left['starts_at'] <=> $right['starts_at']);

        return $slots;
    }

    /** @return array{starts_at: CarbonImmutable, ends_at: CarbonImmutable, duration_minutes: int}|null */
    public function resolveAvailableSlot(
        Provider $provider,
        CarbonImmutable $startsAtUtc,
        int $durationMinutes
    ): ?array {
        if (! $provider->is_active) {
            throw new HttpException(409, trans('availability.errors.provider_inactive'));
        }

        $startsAtUtc = $startsAtUtc->utc();
        $localStart = $startsAtUtc->setTimezone($provider->timezone);
        $localDate = $localStart->format('Y-m-d');
        $dayOfWeek = $localStart->dayOfWeek;

        $rules = ProviderAvailability::query()
            ->where('provider_id', $provider->id)
            ->where(function ($query) use ($dayOfWeek, $localDate) {
                $query->where(function ($q) use ($dayOfWeek) {
                    $q->where('is_recurring', true)
                        ->where('day_of_week', $dayOfWeek);
                })->orWhere(function ($q) use ($localDate) {
                    $q->where('is_recurring', false)
                        ->whereDate('specific_date', $localDate);
                });
            })
            ->where('slot_duration_minutes', $durationMinutes)
            ->get(['start_time', 'end_time', 'slot_duration_minutes']);

        $targetTimestamp = $startsAtUtc->getTimestamp();
        $timezone = new DateTimeZone($provider->timezone);

        foreach ($rules as $rule) {
            $ruleData = [
                'start_time' => substr($rule->start_time, 0, 5),
                'end_time' => substr($rule->end_time, 0, 5),
                'duration_minutes' => (int) $rule->slot_duration_minutes,
            ];

            foreach ($this->buildRuleSlots($localDate, $ruleData, $timezone) as $candidate) {
                if ($candidate['start'] !== $targetTimestamp) {
                    continue;
                }

                $endsAtUtc = CarbonImmutable::createFromTimestampUTC($candidate['end']);

                if ($this->hasActiveAppointmentOverlap($provider, $startsAtUtc, $endsAtUtc)) {
                    return null;
                }

                return [
                    'starts_at' => $startsAtUtc,
                    'ends_at' => $endsAtUtc,
                    'duration_minutes' => $durationMinutes,
                ];
            }
        }

        return null;
    }

    /**
     * @param  array{start_time: string, end_time: string, duration_minutes: int}  $rule
     * @return array<int, array{start: int, end: int, duration_minutes: int}>
     */
    private function buildRuleSlots(string $localDate, array $rule, DateTimeZone $timezone): array
    {
        $windowStart = new DateTimeImmutable($localDate.' '.$rule['start_time'], $timezone);
        $windowEnd = new DateTimeImmutable($localDate.' '.$rule['end_time'], $timezone);
        $durationSeconds = $rule['duration_minutes'] * 60;
        $slots = [];

        for (
            $timestamp = $windowStart->getTimestamp();
            $timestamp + $durationSeconds <= $windowEnd->getTimestamp();
            $timestamp += $durationSeconds
        ) {
            $slots[] = [
                'start' => $timestamp,
                'end' => $timestamp + $durationSeconds,
                'duration_minutes' => $rule['duration_minutes'],
            ];
        }

        return $slots;
    }

    /**
     * @param  array{start: int, end: int, duration_minutes: int}  $slot
     * @return array<string, int|string>
     */
    private function formatSlot(array $slot, DateTimeZone $timezone, string $timezoneName): array
    {
        $slotStart = (new DateTimeImmutable('@'.$slot['start']))->setTimezone($timezone);
        $slotEnd = (new DateTimeImmutable('@'.$slot['end']))->setTimezone($timezone);

        return [
            'date' => $slotStart->format('Y-m-d'),
            'start_time' => $slotStart->format('H:i'),
            'end_time' => $slotEnd->format('H:i'),
            'starts_at' => gmdate('Y-m-d\TH:i:s\Z', $slot['start']),
            'ends_at' => gmdate('Y-m-d\TH:i:s\Z', $slot['end']),
            'duration_minutes' => $slot['duration_minutes'],
            'timezone' => $timezoneName,
        ];
    }

    /**
     * @param  array{start: int, end: int, duration_minutes: int}  $candidate
     * @param  array<int, array{start: int, end: int}>  $appointments
     */
    private function overlapsAny(array $candidate, array $appointments): bool
    {
        foreach ($appointments as $appointment) {
            if ($candidate['start'] < $appointment['end']
                && $candidate['end'] > $appointment['start']) {
                return true;
            }
        }

        return false;
    }

    private function hasActiveAppointmentOverlap(
        Provider $provider,
        CarbonImmutable $startsAtUtc,
        CarbonImmutable $endsAtUtc
    ): bool {
        return Appointment::query()
            ->where('provider_id', $provider->id)
            ->whereIn('status', [AppointmentStatus::Pending->value, AppointmentStatus::Confirmed->value])
            ->where('starts_at', '<', $endsAtUtc)
            ->where('ends_at', '>', $startsAtUtc)
            ->exists();
    }
}
