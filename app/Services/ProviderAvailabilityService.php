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
    public const SLOT_MINUTES = 60;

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

    /**
     * @return array<int, array<string, string>>
     */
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
            ->get(['is_recurring', 'day_of_week', 'specific_date', 'start_time', 'end_time']);

        $recurringRules = array_fill(0, 7, []);
        $specificRules = [];

        foreach ($rules as $rule) {
            $ruleData = [
                'start_time' => substr($rule->start_time, 0, 5),
                'end_time' => substr($rule->end_time, 0, 5),
            ];

            if ($rule->is_recurring) {
                $recurringRules[$rule->day_of_week][] = $ruleData;
            } else {
                $specificRules[$rule->specific_date->format('Y-m-d')][] = $ruleData;
            }
        }

        $toEnd = CarbonImmutable::createFromFormat('Y-m-d', $toDate, $tz)->endOfDay()->utc();
        $fromStart = CarbonImmutable::createFromFormat('Y-m-d', $fromDate, $tz)->startOfDay()->utc();

        $blockedStarts = Appointment::query()
            ->where('provider_id', $provider->id)
            ->whereIn('status', [AppointmentStatus::Pending->value, AppointmentStatus::Confirmed->value])
            ->whereNotNull('starts_at')
            ->where('starts_at', '<', $toEnd)
            ->where('starts_at', '>=', $fromStart)
            ->get(['starts_at'])
            ->mapWithKeys(fn (Appointment $appointment) => [
                $appointment->starts_at->getTimestamp() => true,
            ])
            ->all();

        $slots = [];
        $slotStepSeconds = self::SLOT_MINUTES * 60;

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
                $windowStartDt = new DateTimeImmutable($localDate.' '.$rule['start_time'], $tz);
                $windowEndDt = new DateTimeImmutable($localDate.' '.$rule['end_time'], $tz);

                $windowStartTs = $windowStartDt->getTimestamp();
                $windowEndTs = $windowEndDt->getTimestamp();

                for ($ts = $windowStartTs; $ts + $slotStepSeconds <= $windowEndTs; $ts += $slotStepSeconds) {
                    if ($ts <= $nowUtcTimestamp || isset($blockedStarts[$ts])) {
                        continue;
                    }

                    $slotStartDt = (new DateTimeImmutable('@'.$ts))->setTimezone($tz);
                    $slotEndDt = (new DateTimeImmutable('@'.($ts + $slotStepSeconds)))->setTimezone($tz);

                    $slots[] = [
                        'date' => $localDate,
                        'start_time' => $slotStartDt->format('H:i'),
                        'end_time' => $slotEndDt->format('H:i'),
                        'starts_at' => gmdate('Y-m-d\TH:i:s\Z', $ts),
                        'ends_at' => gmdate('Y-m-d\TH:i:s\Z', $ts + $slotStepSeconds),
                        'timezone' => $timezone,
                    ];
                }
            }

            $currentDate = $currentDate->addDay();
        }

        return $slots;
    }

    public function isSlotAvailable(Provider $provider, CarbonImmutable $startsAtUtc): bool
    {
        if (! $provider->is_active) {
            throw new HttpException(409, trans('availability.errors.provider_inactive'));
        }

        $startsAtUtc = $startsAtUtc->utc();
        // Removed ->copy() since CarbonImmutable handles immutability natively
        $endsAtUtc = $startsAtUtc->addMinutes(self::SLOT_MINUTES);

        $localStart = $startsAtUtc->setTimezone($provider->timezone);
        $localEnd = $localStart->addMinutes(self::SLOT_MINUTES);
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
            ->where('start_time', '<=', $localStart->format('H:i:s'))
            ->where('end_time', '>=', $localEnd->format('H:i:s'))
            ->get(['start_time']);

        if ($rules->isEmpty()) {
            return false;
        }

        $localStartMinutes = $localStart->hour * 60 + $localStart->minute;
        $matchesRule = false;

        foreach ($rules as $rule) {
            $h = (int) substr($rule->start_time, 0, 2);
            $m = (int) substr($rule->start_time, 3, 2);
            $windowStartMinutes = $h * 60 + $m;

            $diff = $localStartMinutes - $windowStartMinutes;

            if ($diff >= 0 && $diff % self::SLOT_MINUTES === 0) {
                $matchesRule = true;
                break;
            }
        }

        if (! $matchesRule) {
            return false;
        }

        return ! Appointment::query()
            ->where('provider_id', $provider->id)
            ->whereIn('status', [AppointmentStatus::Pending->value, AppointmentStatus::Confirmed->value])
            ->where('starts_at', '<', $endsAtUtc)
            ->where('ends_at', '>', $startsAtUtc)
            ->exists();
    }
}
