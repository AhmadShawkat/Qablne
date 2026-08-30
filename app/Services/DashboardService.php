<?php

namespace App\Services;

use App\Enums\QuestionsDifficulty;
use App\Enums\QuestionsType;
use App\Models\Question;
use App\Models\Submission;
use App\Models\UserSolvedQuestion;
use Illuminate\Support\Collection;

class DashboardService
{
    /**
     * Build the authoritative problem-solving progress summary for one user.
     *
     * Counting rules (kept consistent across every total):
     * - "Eligible for progress" = gradable questions only, i.e. question_type = cp.
     *   oop/sql cannot be submitted, so they can never be solved and are excluded
     *   from every total. Questions are hard-deleted in this codebase (the model
     *   does not use SoftDeletes), so deleted rows are simply absent.
     * - "Solved" = one row per (user, question) in user_solved_questions, written
     *   only on the first accepted submission. Repeated accepted submissions do not
     *   add rows (idempotent). The join back to eligible cp questions guarantees
     *   solved can never exceed eligible.
     * - "Submissions" = every submission the user has made, in any status
     *   (pending, running, accepted, or any rejected verdict).
     *
     * @return array<string, mixed>
     */
    public function progressFor(int $userId): array
    {
        $eligibleByDifficulty = $this->countEligibleByDifficulty();
        $solvedByDifficulty = $this->countSolvedByDifficulty($userId);

        $eligibleTotal = (int) $eligibleByDifficulty->sum();
        $solvedTotal = (int) $solvedByDifficulty->sum();

        $submissionsTotal = Submission::query()
            ->where('user_id', $userId)
            ->count();

        return [
            'totals' => [
                'eligible_questions' => $eligibleTotal,
                'solved_questions' => $solvedTotal,
                'submissions' => $submissionsTotal,
            ],
            'by_difficulty' => collect(QuestionsDifficulty::cases())
                ->map(fn (QuestionsDifficulty $difficulty) => [
                    'difficulty' => $difficulty->value,
                    'eligible' => (int) ($eligibleByDifficulty[$difficulty->value] ?? 0),
                    'solved' => (int) ($solvedByDifficulty[$difficulty->value] ?? 0),
                ])
                ->all(),
            // Only cp is gradable, so cp carries the totals and the other types
            // are always zero — the breakdown stays present and stable regardless.
            'by_type' => collect(QuestionsType::cases())
                ->map(fn (QuestionsType $type) => [
                    'question_type' => $type->value,
                    'eligible' => $type === QuestionsType::Cp ? $eligibleTotal : 0,
                    'solved' => $type === QuestionsType::Cp ? $solvedTotal : 0,
                ])
                ->all(),
        ];
    }

    /**
     * @return Collection<string, int> keyed by difficulty value
     */
    private function countEligibleByDifficulty(): Collection
    {
        return Question::query()
            ->where('question_type', QuestionsType::Cp->value)
            ->selectRaw('difficulty, COUNT(*) as aggregate')
            ->groupBy('difficulty')
            ->pluck('aggregate', 'difficulty');
    }

    /**
     * @return Collection<string, int> keyed by difficulty value
     */
    private function countSolvedByDifficulty(int $userId): Collection
    {
        return UserSolvedQuestion::query()
            ->where('user_solved_questions.user_id', $userId)
            ->join('questions', 'questions.id', '=', 'user_solved_questions.question_id')
            ->where('questions.question_type', QuestionsType::Cp->value)
            ->selectRaw('questions.difficulty as difficulty, COUNT(*) as aggregate')
            ->groupBy('questions.difficulty')
            ->pluck('aggregate', 'difficulty');
    }
}
