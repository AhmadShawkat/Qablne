<?php

namespace App\Policies;

use App\Models\User;

class CoachPolicy
{
    /**
     * Own-profile read: any non-admin may hit the endpoint (a missing profile
     * then yields 404). Admins manage coaches through the admin surface, so
     * they are refused their "own" coach profile.
     */
    public function viewOwn(User $user): bool
    {
        return ! $user->isAdmin();
    }

    /**
     * Only an actual coach may update their coach profile.
     */
    public function updateOwn(User $user): bool
    {
        return $user->isCoach();
    }
}
