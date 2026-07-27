<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Provider;
use RuntimeException;

class AppointmentService extends BaseService
{
    protected string $model = Appointment::class;

    public function create(array $data): Appointment
    {
        $provider = Provider::findOrFail($data['provider_id']);
        $data['price_at_booking'] = $provider->hour_price;
        $data['currency']         = $provider->currency;
        $data['status']           = AppointmentStatus::Pending;

        return parent::create($data);
    }

    public function confirm(Appointment $appointment, array $data): Appointment
    {
        if ($appointment->status !== AppointmentStatus::Pending) {
            throw new RuntimeException(trans('messages.error.appointment_not_pending'));
        }

        $appointment->update([
            'status'       => AppointmentStatus::Confirmed,
            'meeting_link' => $data['meeting_link'] ?? null,
        ]);

        return $appointment->fresh();
    }

    public function cancel(Appointment $appointment, ?string $cancellationNote, int $cancelledBy): Appointment
    {
        if (!in_array($appointment->status, [AppointmentStatus::Pending, AppointmentStatus::Confirmed], true)) {
            throw new RuntimeException(trans('messages.error.appointment_not_cancellable'));
        }

        $appointment->update([
            'status'            => AppointmentStatus::Cancelled,
            'cancelled_by'      => $cancelledBy,
            'cancellation_note' => $cancellationNote,
        ]);

        return $appointment->fresh();
    }

    public function complete(Appointment $appointment): Appointment
    {
        if ($appointment->status !== AppointmentStatus::Confirmed) {
            throw new RuntimeException(trans('messages.error.appointment_must_be_confirmed'));
        }

        $appointment->update(['status' => AppointmentStatus::Completed]);
        return $appointment->fresh();
    }

    public function payment(Appointment $appointment): Appointment
    {
        if ($appointment->status !== AppointmentStatus::Completed) {
            throw new RuntimeException(trans('messages.error.appointment_must_be_completed'));
        }
        if ($appointment->payment_confirmed) {
            throw new RuntimeException(trans('messages.error.payment_already_confirmed'));
        }

        $appointment->update(['payment_confirmed' => true]);
        return $appointment->fresh();
    }
}
