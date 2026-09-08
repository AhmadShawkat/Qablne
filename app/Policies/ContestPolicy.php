<?php

namespace App\Policies;

use App\Models\Contest;
use App\Models\User;

class ContestPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // list query filters drafts
    }

    public function view(User $user, Contest $contest): bool
    {
        if ($user->isAdmin() || $contest->created_by === $user->id) {
            return true;
        }

        if (! $contest->isPublished()) {
            return false;
        }

        if ($contest->group_id === null) {
            return true;
        }

        // Group-scoped: only the group owner or an accepted member may view.
        $group = $contest->group;

        return $group !== null
            && ($group->created_by === $user->id || $group->hasAcceptedMember($user));
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isCoach();
    }

    public function update(User $user, Contest $contest): bool
    {
        return $user->isAdmin() || $contest->created_by === $user->id;
    }

    public function delete(User $user, Contest $contest): bool
    {
        return $this->update($user, $contest);
    }

    public function manageProblems(User $user, Contest $contest): bool
    {
        return $this->update($user, $contest);
    }

    /**
     * A published contest that has not yet ended can be registered for.
     */
    public function register(User $user, Contest $contest): bool
    {
        return $contest->isPublished() && ! $contest->hasEnded();
    }
}
