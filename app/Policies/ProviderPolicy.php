<?php

namespace App\Policies;

use App\Models\Provider;
use App\Models\User;

class ProviderPolicy
{
    /**
     * Any authenticated user can view a list of providers.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Any authenticated user can view a specific provider.
     */
    public function view(User $user, Provider $provider): bool
    {
        return true;
    }

    /**
     * Only admins can create a provider record directly (registration covers the normal flow).
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Provider can update their own record; admin can update any.
     */
    public function update(User $user, Provider $provider): bool
    {
        return $user->isAdmin() || ($user->isProvider() && $user->provider->id === $provider->id);
    }

    /**
     * Only admins can delete a provider.
     */
    public function delete(User $user, Provider $provider): bool
    {
        return $user->isAdmin();
    }
}
