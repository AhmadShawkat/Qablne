<?php

namespace App\Policies;

use App\Models\CompanyQuestion;
use App\Models\User;

class CompanyQuestionPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, CompanyQuestion $companyQuestion): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, CompanyQuestion $companyQuestion): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, CompanyQuestion $companyQuestion): bool
    {
        return $user->isAdmin();
    }
}
