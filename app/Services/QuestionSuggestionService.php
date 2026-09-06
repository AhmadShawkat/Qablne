<?php

namespace App\Services;

use App\Enums\QuestionVisibility;
use App\Models\Question;
use App\Models\UserSolvedQuestion;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class QuestionSuggestionService
{
    /**
     * The global "problem of the day": a single cp question chosen
     * deterministically from the UTC calendar date, so every user sees the same
     * problem on a given day. Carries is_solved for the calling user. Only cp is
     * solvable today, so the pool is cp questions.
     */
    public function dailyFor(int $userId): ?Question
    {
        $ids = Question::query()
            ->where('question_type', 'cp')
            ->where('visibility', QuestionVisibility::Public->value)
            ->orderBy('id')
            ->pluck('id');

        if ($ids->isEmpty()) {
            return null;
        }

        $index = crc32(CarbonImmutable::now('UTC')->toDateString()) % $ids->count();

        return Question::query()
            ->whereKey($ids[$index])
            ->with(['tags:id,name', 'companies:id,name,logo_path'])
            ->withExists([
                'solvedBy as is_solved' => fn (Builder $q) => $q->where('user_id', $userId),
            ])
            ->first();
    }

    /**
     * Up to $limit unsolved cp questions to try next, targeted at the
     * (question_type, difficulty) the user has solved most. Today every solve is
     * cp, so difficulty drives the target; the type dimension is already wired
     * for when oop/sql become solvable. Backfills with the easiest unsolved cp
     * questions when the target bucket is too small or the user is brand new.
     *
     * @return Collection<int, Question>
     */
    public function recommendedFor(int $userId, ?int $excludeId = null, int $limit = 5): Collection
    {
        $target = UserSolvedQuestion::query()
            ->where('user_solved_questions.user_id', $userId)
            ->join('questions', 'questions.id', '=', 'user_solved_questions.question_id')
            ->selectRaw('questions.question_type as question_type, questions.difficulty as difficulty, COUNT(*) as solved_count')
            ->groupBy('questions.question_type', 'questions.difficulty')
            ->orderByDesc('solved_count')
            ->orderBy('questions.difficulty')
            ->first();

        $base = fn (): Builder => Question::query()
            ->where('question_type', 'cp')
            ->where('visibility', QuestionVisibility::Public->value)
            ->when($excludeId !== null, fn (Builder $q) => $q->whereKeyNot($excludeId))
            ->whereDoesntHave('solvedBy', fn (Builder $q) => $q->where('user_id', $userId))
            ->with(['tags:id,name', 'companies:id,name,logo_path']);

        $results = collect();

        if ($target !== null) {
            $results = $base()
                ->where('difficulty', $target->difficulty)
                ->orderBy('id')
                ->limit($limit)
                ->get();
        }

        if ($results->count() < $limit) {
            $backfill = $base()
                ->when($results->isNotEmpty(), fn (Builder $q) => $q->whereNotIn('id', $results->pluck('id')->all()))
                // Easiest first.
                ->orderByRaw("CASE difficulty WHEN 'easy' THEN 0 WHEN 'medium' THEN 1 ELSE 2 END")
                ->orderBy('id')
                ->limit($limit - $results->count())
                ->get();

            $results = $results->concat($backfill);
        }

        return $results->each(fn (Question $question) => $question->setAttribute('is_solved', false));
    }
}
