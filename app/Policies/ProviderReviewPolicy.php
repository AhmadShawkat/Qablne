<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\Provider;
use App\Models\ProviderReview;
use App\Models\User;

class ProviderReviewPolicy
{
    /**
     * A review may only be left by a regular user who has actually had a
     * completed session with the provider. Providers and admins are not
     * "regular", so they cannot review (and a provider reviewing their own
     * profile is impossible by construction).
     */
    public function create(User $user, Provider $provider): bool
    {
        return $user->isRegular()
            && Appointment::query()
                ->byStudent($user->id)
                ->byProvider($provider->id)
                ->completed()
                ->exists();
    }

    public function delete(User $user, ProviderReview $review): bool
    {
        return $user->isAdmin() || $user->id === $review->user_id;
    }
}
