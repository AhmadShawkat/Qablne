<?php

namespace App\Policies;

use App\Models\ProviderApplication;
use App\Models\User;

class ProviderApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, ProviderApplication $application): bool
    {
        return $user->isAdmin() || $application->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->isRegular();
    }

    public function approve(User $user, ProviderApplication $application): bool
    {
        return $user->isAdmin();
    }

    public function reject(User $user, ProviderApplication $application): bool
    {
        return $user->isAdmin();
    }
}
