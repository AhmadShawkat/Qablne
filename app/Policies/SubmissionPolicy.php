<?php

namespace App\Policies;

use App\Models\Question;
use App\Models\Submission;
use App\Models\User;

class SubmissionPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Submission $submission): bool
    {
        return $user->isAdmin() || $user->id === $submission->user_id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function viewAnyForQuestion(User $user, Question $question): bool
    {
        return true;
    }
}
