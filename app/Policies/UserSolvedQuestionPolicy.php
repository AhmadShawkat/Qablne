<?php

namespace App\Policies;

use App\Models\User;
use App\Models\UserSolvedQuestion;

class UserSolvedQuestionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, UserSolvedQuestion $userSolvedQuestion): bool
    {
        return $user->isAdmin() || $user->id === $userSolvedQuestion->user_id;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, UserSolvedQuestion $userSolvedQuestion): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, UserSolvedQuestion $userSolvedQuestion): bool
    {
        return $user->isAdmin();
    }
}
