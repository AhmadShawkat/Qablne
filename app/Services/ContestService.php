<?php

namespace App\Services;

use App\Enums\ContestParticipantType;
use App\Models\Contest;
use App\Models\ContestParticipant;
use App\Models\ContestProblem;
use App\Models\ContestSubmission;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ContestService extends BaseService
{
    protected string $model = Contest::class;

    /**
     * Published contests plus the caller's own drafts (admins see all).
     */
    public function getAllVisible(User $user, array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = Contest::query()
            ->visibleTo($user)
            ->with('creator:id,name')
            ->withCount('participants');

        if (filled($filters['search'] ?? null)) {
            $query->filter(['search' => $filters['search']]);
        }

        if (filled($filters['status'] ?? null)) {
            $query->where('status', $filters['status']);
        }

        return $query->orderByDesc('starts_at')->orderByDesc('id')->paginate($perPage);
    }

    public function createForOwner(array $data, User $author): Contest
    {
        $data['created_by'] = $author->id;

        return Contest::create($data);
    }

    /**
     * Attach a question as a contest problem. Alias auto-assigns to the next
     * spreadsheet-style letter (A, B, ... Z, AA) when not supplied. Duplicate
     * question or alias is a 409 (also guarded by unique constraints).
     */
    public function addProblem(
        Contest $contest,
        int $questionId,
        ?string $alias = null,
        int $points = 1,
        ?int $position = null
    ): ContestProblem {
        if ($contest->problems()->where('question_id', $questionId)->exists()) {
            throw new HttpException(409, trans('contests.problem_already_added'));
        }

        $count = $contest->problems()->count();
        $alias = $alias !== null ? strtoupper($alias) : $this->aliasForIndex($count);

        if ($contest->problems()->where('alias', $alias)->exists()) {
            throw new HttpException(409, trans('contests.alias_taken'));
        }

        return $contest->problems()->create([
            'question_id' => $questionId,
            'alias' => $alias,
            'position' => $position ?? ($count + 1),
            'points' => $points,
        ]);
    }

    public function removeProblem(ContestProblem $problem): void
    {
        $problem->delete();
    }

    /**
     * Register the user as an individual participant.
     */
    public function registerIndividual(Contest $contest, User $user): void
    {
        if ($contest->is_team_based) {
            throw new HttpException(409, trans('contests.team_registration_required'));
        }

        if ($contest->participants()->where('user_id', $user->id)->exists()) {
            throw new HttpException(409, trans('contests.already_registered'));
        }

        $contest->participants()->create([
            'user_id' => $user->id,
            'type' => ContestParticipantType::Individual,
        ]);
    }

    public function isParticipant(Contest $contest, User $user): bool
    {
        return $contest->participants()->where('user_id', $user->id)->exists();
    }

    public function participantFor(Contest $contest, User $user): ?ContestParticipant
    {
        return $contest->participants()->where('user_id', $user->id)->first();
    }

    /**
     * Ensure the user may submit right now and return their participant row.
     * Only registered participants may submit, and only while the contest is
     * live (not before it starts, not after it ends).
     */
    public function assertCanSubmit(Contest $contest, User $user): ContestParticipant
    {
        $participant = $this->participantFor($contest, $user);

        if (! $participant) {
            throw new HttpException(403, trans('contests.not_registered'));
        }

        if (! $contest->hasStarted()) {
            throw new HttpException(403, trans('contests.problems_locked'));
        }

        if ($contest->hasEnded()) {
            throw new HttpException(409, trans('contests.contest_over'));
        }

        return $participant;
    }

    public function recordContestSubmission(
        Contest $contest,
        ContestProblem $problem,
        ContestParticipant $participant,
        Submission $submission
    ): ContestSubmission {
        return ContestSubmission::create([
            'contest_id' => $contest->id,
            'contest_problem_id' => $problem->id,
            'submission_id' => $submission->id,
            'participant_id' => $participant->id,
            'submitted_at' => now(),
        ]);
    }

    /**
     * The contest-scoped visibility override — the only place a private/unpublished
     * question is revealed. Problems are readable when the viewer is the admin or
     * owner (always), or once the contest has started: during the live window only
     * to registered participants, and freely after it has ended.
     */
    public function canAccessProblems(Contest $contest, User $user): bool
    {
        if ($user->isAdmin() || $contest->created_by === $user->id) {
            return true;
        }

        if (! $contest->hasStarted()) {
            return false;
        }

        if ($contest->hasEnded()) {
            return true;
        }

        return $this->isParticipant($contest, $user);
    }

    public function findProblemByAlias(Contest $contest, string $alias): ContestProblem
    {
        return $contest->problems()
            ->where('alias', strtoupper($alias))
            ->firstOr(fn () => throw new HttpException(404, trans('contests.problem_not_found')));
    }

    /**
     * Convert a 0-based index to a spreadsheet-style alias: 0->A, 25->Z, 26->AA.
     */
    private function aliasForIndex(int $index): string
    {
        $alias = '';
        $n = $index + 1;

        while ($n > 0) {
            $n--;
            $alias = chr(65 + ($n % 26)).$alias;
            $n = intdiv($n, 26);
        }

        return $alias;
    }
}
