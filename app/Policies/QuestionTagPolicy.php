<?php

namespace App\Policies;

use App\Models\User;
use App\Models\QuestionTag;

class QuestionTagPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // any authenticated user can list pivot records
    }

    public function view(User $user, QuestionTag $questionTag): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, QuestionTag $questionTag): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, QuestionTag $questionTag): bool
    {
        return $user->isAdmin();
    }
}
