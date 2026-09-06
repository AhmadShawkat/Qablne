<?php

namespace App\Policies;

use App\Models\Question;
use App\Models\Tutorial;
use App\Models\User;

class TutorialPolicy
{
    /**
     * Create/replace a tutorial for a question: admins on any question, coaches
     * only on the questions they authored. (Viewing is gated by the question's
     * own visibility via QuestionPolicy::view in the controller.)
     */
    public function create(User $user, Question $question): bool
    {
        return $user->isAdmin() || $question->created_by === $user->id;
    }

    public function update(User $user, Tutorial $tutorial): bool
    {
        return $user->isAdmin() || $tutorial->question->created_by === $user->id;
    }

    public function delete(User $user, Tutorial $tutorial): bool
    {
        return $this->update($user, $tutorial);
    }
}
