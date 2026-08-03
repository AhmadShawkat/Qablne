<?php

namespace App\Policies;

use App\Models\Provider;
use App\Models\User;

class ProviderPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Provider $provider): bool
    {
        return $provider->is_active
            || $user->isAdmin()
            || ($user->isProvider() && $user->provider?->id === $provider->id);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Provider $provider): bool
    {
        return $user->isAdmin()
            || ($user->isProvider() && $user->provider?->id === $provider->id);
    }

    public function delete(User $user, Provider $provider): bool
    {
        return $user->isAdmin();
    }

    public function viewOwn(User $user): bool
    {
        return $user->isRegular() || $user->isProvider();
    }

    public function createOwn(User $user): bool
    {
        return $user->isRegular();
    }

    public function updateOwn(User $user): bool
    {
        return $user->isProvider();
    }
}
