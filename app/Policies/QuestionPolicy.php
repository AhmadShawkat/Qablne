<?php

namespace App\Policies;

use App\Enums\QuestionVisibility;
use App\Models\Question;
use App\Models\User;

class QuestionPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // any authenticated user; list queries filter by visibility
    }

    public function view(User $user, Question $question): bool
    {
        return $user->isAdmin()
            || $question->visibility === QuestionVisibility::Public
            || $question->created_by === $user->id;
    }

    /**
     * Admins and coaches may author questions.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isCoach();
    }

    /**
     * Admins may edit any question; a coach may edit only the questions they
     * authored.
     */
    public function update(User $user, Question $question): bool
    {
        return $user->isAdmin() || $question->created_by === $user->id;
    }

    public function delete(User $user, Question $question): bool
    {
        return $user->isAdmin() || $question->created_by === $user->id;
    }
}
