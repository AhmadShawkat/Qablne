<?php

namespace App\Policies;

use App\Models\Question;
use App\Models\Submission;
use App\Models\User;

class SubmissionPolicy
{
    public function view(User $user, Submission $submission): bool
    {
        return $user->isAdmin() || $user->id === $submission->user_id;
    }

    public function create(User $user): bool
    {
        return $user->isRegular();
    }

    public function viewAnyForQuestion(User $user, Question $question): bool
    {
        return $user->isRegular();
    }
}
