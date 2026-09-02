<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Provider;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AppointmentService extends BaseService
{
    protected string $model = Appointment::class;

    public function __construct(
        private readonly ProviderAvailabilityService $availabilityService
    ) {
        parent::__construct();
    }

    public function getForUser(User $user, array $filters, int $perPage): LengthAwarePaginator
    {
        $query = Appointment::query()->with([
            'provider:id,user_id,timezone',
            'provider.user:id,name',
            'student:id,name',
        ]);

        if ($user->isRegular()) {
            $query->where('student_id', $user->id);
        } elseif ($user->isProvider()) {
            $query->where('provider_id', $user->provider?->id ?? 0);
        }

        if (filled($filters['status'] ?? null)) {
            $query->where('status', $filters['status']);
        }

        return $query
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function getDetails(Appointment $appointment): Appointment
    {
        return $appointment->load([
            'provider:id,user_id,timezone',
            'provider.user:id,name',
            'student:id,name',
        ]);
    }

    public function create(array $data): Appointment
    {
        $startsAt = CarbonImmutable::parse($data['starts_at'])->utc();
        $durationMinutes = (int) ($data['duration_minutes']
            ?? ProviderAvailabilityService::DEFAULT_SLOT_MINUTES);

        return DB::transaction(function () use ($data, $startsAt, $durationMinutes): Appointment {
            $provider = Provider::query()
                ->lockForUpdate()
                ->findOrFail($data['provider_id']);
            $now = CarbonImmutable::now('UTC');

            if ($startsAt->lessThanOrEqualTo($now)) {
                throw new HttpException(409, trans('appointments.errors.appointment_must_be_future'));
            }

            $latestBookingDate = CarbonImmutable::now($provider->timezone)
                ->startOfDay()
                ->addDays(ProviderAvailabilityService::BOOKING_RANGE_DAYS);

            if ($startsAt->setTimezone($provider->timezone)->startOfDay()->greaterThan($latestBookingDate)) {
                throw new HttpException(409, trans('appointments.errors.appointment_outside_booking_range'));
            }

            $slot = $this->availabilityService->resolveAvailableSlot(
                $provider,
                $startsAt,
                $durationMinutes
            );

            if (! $slot) {
                throw new HttpException(409, trans('appointments.errors.appointment_slot_unavailable'));
            }

            $endsAt = $slot['ends_at'];

            $appointment = Appointment::create([
                'provider_id' => $provider->id,
                'student_id' => $data['student_id'],
                'date' => $startsAt->format('Y-m-d'),
                'start_time' => $startsAt->format('H:i:s'),
                'end_time' => $endsAt->format('H:i:s'),
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => AppointmentStatus::Pending,
                'notes' => $data['notes'] ?? null,
                'price_at_booking' => $provider->hour_price,
                'currency' => $provider->currency,
            ]);

            return $this->getDetails($appointment);
        });
    }

    public function confirm(Appointment $appointment, array $data): Appointment
    {
        return DB::transaction(function () use ($appointment, $data): Appointment {
            $locked = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);

            if ($locked->status !== AppointmentStatus::Pending) {
                throw new HttpException(409, trans('appointments.errors.appointment_not_pending'));
            }

            $locked->update([
                'status' => AppointmentStatus::Confirmed,
                'meeting_link' => $data['meeting_link'],
            ]);

            return $this->getDetails($locked->fresh());
        });
    }

    public function cancel(
        Appointment $appointment,
        ?string $cancellationNote,
        int $cancelledBy
    ): Appointment {
        return DB::transaction(function () use ($appointment, $cancellationNote, $cancelledBy): Appointment {
            $locked = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);

            if (! in_array($locked->status, [AppointmentStatus::Pending, AppointmentStatus::Confirmed], true)) {
                throw new HttpException(409, trans('appointments.errors.appointment_not_cancellable'));
            }

            $locked->update([
                'status' => AppointmentStatus::Cancelled,
                'cancelled_by' => $cancelledBy,
                'cancellation_note' => $cancellationNote,
            ]);

            return $this->getDetails($locked->fresh());
        });
    }

    public function complete(Appointment $appointment): Appointment
    {
        return DB::transaction(function () use ($appointment): Appointment {
            $locked = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);

            if ($locked->status !== AppointmentStatus::Confirmed) {
                throw new HttpException(409, trans('appointments.errors.appointment_must_be_confirmed'));
            }

            $locked->update([
                'status' => AppointmentStatus::Completed,
            ]);

            return $this->getDetails($locked->fresh());
        });
    }

    public function payment(Appointment $appointment): Appointment
    {
        return DB::transaction(function () use ($appointment): Appointment {
            $locked = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);

            if ($locked->status !== AppointmentStatus::Completed) {
                throw new HttpException(409, trans('appointments.errors.appointment_must_be_completed'));
            }

            if ($locked->payment_confirmed) {
                throw new HttpException(409, trans('appointments.errors.payment_already_confirmed'));
            }

            $locked->update(['payment_confirmed' => true]);

            return $this->getDetails($locked->fresh());
        });
    }

    public function markNoShow(Appointment $appointment): Appointment
    {
        return DB::transaction(function () use ($appointment): Appointment {
            $locked = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);

            if ($locked->status !== AppointmentStatus::Confirmed) {
                throw new HttpException(409, trans('appointments.errors.appointment_must_be_confirmed'));
            }

            if (! $locked->starts_at || $locked->starts_at->isFuture()) {
                throw new HttpException(409, trans('appointments.errors.appointment_not_started'));
            }

            $locked->update([
                'status' => AppointmentStatus::NoShow,
            ]);

            return $this->getDetails($locked->fresh());
        });
    }
}
