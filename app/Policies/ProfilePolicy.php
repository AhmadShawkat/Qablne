<?php

namespace App\Policies;

use App\Models\Profile;
use App\Models\User;

class ProfilePolicy
{
    /**
     * Determine whether the user can view a profile.
     */
    public function view(User $user, Profile $profile): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update their own profile.
     */
    public function update(User $user, Profile $profile): bool
    {
        return $user->id === $profile->user_id;
    }
}
