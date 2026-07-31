<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Appointment $appointment): bool
    {
        return $this->owns($user, $appointment);
    }

    public function create(User $user): bool
    {
        return $user->isStudent();
    }

    public function confirm(User $user, Appointment $appointment): bool
    {
        return $this->isOwningProvider($user, $appointment);
    }

    public function cancel(User $user, Appointment $appointment): bool
    {
        return $appointment->student_id === $user->id
            || $this->isOwningProvider($user, $appointment);
    }

    public function complete(User $user, Appointment $appointment): bool
    {
        return $this->isOwningProvider($user, $appointment);
    }

    public function payment(User $user, Appointment $appointment): bool
    {
        return $this->isOwningProvider($user, $appointment);
    }

    public function noShow(User $user, Appointment $appointment): bool
    {
        return $this->isOwningProvider($user, $appointment);
    }

    protected function owns(User $user, Appointment $appointment): bool
    {
        return $user->isAdmin()
            || $appointment->student_id === $user->id
            || $this->isOwningProvider($user, $appointment);
    }

    protected function isOwningProvider(User $user, Appointment $appointment): bool
    {
        return $user->isProvider()
            && $user->provider?->id === $appointment->provider_id;
    }
}
