<?php

namespace App\Policies;

use App\Enums\QuestionVisibility;
use App\Models\Sheet;
use App\Models\User;

class SheetPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // list query filters by visibility
    }

    public function view(User $user, Sheet $sheet): bool
    {
        if ($user->isAdmin() || $sheet->created_by === $user->id) {
            return true;
        }

        if ($sheet->visibility !== QuestionVisibility::Public) {
            return false;
        }

        if ($sheet->group_id === null) {
            return true;
        }

        // Group-scoped: only the group owner or an accepted member may view.
        $group = $sheet->group;

        return $group !== null
            && ($group->created_by === $user->id || $group->hasAcceptedMember($user));
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isCoach();
    }

    public function update(User $user, Sheet $sheet): bool
    {
        return $user->isAdmin() || $sheet->created_by === $user->id;
    }

    public function delete(User $user, Sheet $sheet): bool
    {
        return $this->update($user, $sheet);
    }

    /**
     * Adding / removing / reordering problems is an owner-or-admin action.
     */
    public function manageProblems(User $user, Sheet $sheet): bool
    {
        return $this->update($user, $sheet);
    }
}
