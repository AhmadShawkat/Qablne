<?php

namespace App\Policies;

use App\Models\CoachApplication;
use App\Models\User;

class CoachApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, CoachApplication $application): bool
    {
        return $user->isAdmin() || $application->user_id === $user->id;
    }

    /**
     * Any non-admin who is not already a coach may apply (providers included).
     */
    public function create(User $user): bool
    {
        return ! $user->isAdmin() && ! $user->isCoach();
    }

    public function approve(User $user, CoachApplication $application): bool
    {
        return $user->isAdmin();
    }

    public function reject(User $user, CoachApplication $application): bool
    {
        return $user->isAdmin();
    }
}
