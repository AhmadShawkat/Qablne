<?php

namespace App\Services;

use App\Enums\QuestionsDifficulty;
use App\Enums\QuestionsType;
use App\Models\Question;
use App\Models\Submission;
use App\Models\UserSolvedQuestion;
use Illuminate\Support\Carbon;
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
     * On top of the counts, the summary carries two activity views derived from
     * the same solved rows, both bucketed into local days using $timezone:
     * - "streak" = the current run of consecutive days (ending today, or ending
     *   yesterday when today has no solve yet) on which the user solved at least
     *   one problem. Missing a whole day resets it to zero.
     * - "calendar" = one { date, count } entry per active day of the current
     *   calendar year, for the GitHub/Codeforces-style contribution heatmap.
     *
     * @return array<string, mixed>
     */
    public function progressFor(int $userId, string $timezone = 'UTC'): array
    {
        $eligibleByDifficulty = $this->countEligibleByDifficulty();
        $solvedByDifficulty = $this->countSolvedByDifficulty($userId);

        $eligibleTotal = (int) $eligibleByDifficulty->sum();
        $solvedTotal = (int) $solvedByDifficulty->sum();

        $submissionsTotal = Submission::query()
            ->where('user_id', $userId)
            ->count();

        $solvesPerDay = $this->solvesPerLocalDay($userId, $timezone);

        return [
            'streak' => $this->currentStreak($solvesPerDay, $timezone),
            'calendar' => $this->calendarForCurrentYear($solvesPerDay, $timezone),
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
     * Map every solved question to its local calendar day and count how many
     * solves landed on each day. One row per (user, question) means the count
     * per day equals the number of problems solved that day.
     *
     * @return array<string, int> local 'Y-m-d' date => solves that day
     */
    private function solvesPerLocalDay(int $userId, string $timezone): array
    {
        return UserSolvedQuestion::query()
            ->where('user_id', $userId)
            ->get(['solved_at'])
            ->reduce(function (array $carry, UserSolvedQuestion $solved) use ($timezone): array {
                $date = $solved->solved_at->copy()->setTimezone($timezone)->toDateString();
                $carry[$date] = ($carry[$date] ?? 0) + 1;

                return $carry;
            }, []);
    }

    /**
     * Length of the consecutive-day solve run ending today (in $timezone). If
     * today has no solve yet, the run ending yesterday still counts — the day is
     * not over, so the streak is not yet lost. Any full missed day resets to 0.
     *
     * @param  array<string, int>  $solvesPerDay  local 'Y-m-d' date => count
     */
    private function currentStreak(array $solvesPerDay, string $timezone): int
    {
        if ($solvesPerDay === []) {
            return 0;
        }

        $cursor = Carbon::now($timezone)->startOfDay();

        // Anchor on today when active, otherwise fall back to yesterday.
        if (! isset($solvesPerDay[$cursor->toDateString()])) {
            $cursor->subDay();

            if (! isset($solvesPerDay[$cursor->toDateString()])) {
                return 0;
            }
        }

        $streak = 0;
        while (isset($solvesPerDay[$cursor->toDateString()])) {
            $streak++;
            $cursor->subDay();
        }

        return $streak;
    }

    /**
     * Active days of the current calendar year as ascending { date, count }
     * rows for the contribution heatmap. Empty days are omitted.
     *
     * @param  array<string, int>  $solvesPerDay  local 'Y-m-d' date => count
     * @return array<int, array{date: string, count: int}>
     */
    private function calendarForCurrentYear(array $solvesPerDay, string $timezone): array
    {
        $year = Carbon::now($timezone)->format('Y');

        ksort($solvesPerDay);

        $calendar = [];
        foreach ($solvesPerDay as $date => $count) {
            if (str_starts_with($date, $year.'-')) {
                $calendar[] = ['date' => $date, 'count' => $count];
            }
        }

        return $calendar;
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
