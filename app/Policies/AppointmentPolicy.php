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
        return $user->isProvider() && $user->provider->id === $appointment->provider_id;
    }

    public function cancel(User $user, Appointment $appointment): bool
    {
        return $this->owns($user, $appointment);
    }

    public function complete(User $user, Appointment $appointment): bool
    {
        return $user->isProvider() && $user->provider->id === $appointment->provider_id;
    }

    public function payment(User $user, Appointment $appointment): bool
    {
        return $user->isProvider() && $user->provider->id === $appointment->provider_id;
    }

    protected function owns(User $user, Appointment $appointment): bool
    {
        return $user->isAdmin()
            || $appointment->student_id === $user->id
            || ($user->isProvider() && $user->provider->id === $appointment->provider_id);
    }
}
