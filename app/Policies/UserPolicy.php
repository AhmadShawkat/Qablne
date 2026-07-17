<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, User $target): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, User $target): bool
    {
        return $user->isAdmin();
    }

    /**
     * Allow a user to update their own profile (name, email).
     * Admin can update any user's profile.
     */
    public function updateProfile(User $user, User $target): bool
    {
        return $user->isAdmin() || $user->id === $target->id;
    }

    /**
     * Only admin can change a user's role.
     */
    public function updateRole(User $user, User $target): bool
    {
        return $user->isAdmin();
    }

    /**
     * Only admin can change a user's status.
     */
    public function updateStatus(User $user, User $target): bool
    {
        return $user->isAdmin();
    }
}
