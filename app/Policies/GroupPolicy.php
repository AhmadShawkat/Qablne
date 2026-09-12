<?php

namespace App\Policies;

use App\Enums\QuestionVisibility;
use App\Models\Group;
use App\Models\User;

class GroupPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // list query filters by visibility + membership
    }

    public function view(User $user, Group $group): bool
    {
        return $user->isAdmin()
            || $group->created_by === $user->id
            || $group->visibility === QuestionVisibility::Public
            || $group->hasAcceptedMember($user);
    }

    /**
     * Coaches and admins run groups.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isCoach();
    }

    public function update(User $user, Group $group): bool
    {
        return $user->isAdmin() || $group->created_by === $user->id;
    }

    public function delete(User $user, Group $group): bool
    {
        return $this->update($user, $group);
    }

    /**
     * Requesting to join is for any authenticated user who does not already own
     * the group. Duplicate/again-after-rejection handling lives in the service.
     */
    public function join(User $user, Group $group): bool
    {
        return ! $user->isAdmin() && $group->created_by !== $user->id;
    }

    /**
     * Listing members and accepting / rejecting requests is an owner-or-admin
     * action.
     */
    public function manageMembers(User $user, Group $group): bool
    {
        return $this->update($user, $group);
    }
}
