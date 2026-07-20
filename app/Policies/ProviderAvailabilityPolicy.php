<?php

namespace App\Policies;

use App\Models\Provider;
use App\Models\ProviderAvailability;
use App\Models\User;

class ProviderAvailabilityPolicy
{
    /**
     * A provider may create an availability slot only for their own provider record.
     * Called as $this->authorize('create', [ProviderAvailability::class, $provider]).
     */
    public function create(User $user, Provider $provider): bool
    {
        return $user->isProvider()
            && $user->provider
            && $user->provider->id === $provider->id;
    }

    /**
     * A provider may delete only their own availability slot.
     */
    public function delete(User $user, ProviderAvailability $availability): bool
    {
        return $user->isProvider()
            && $user->provider
            && $user->provider->id === $availability->provider_id;
    }
}
