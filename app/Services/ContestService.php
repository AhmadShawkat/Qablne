<?php

namespace App\Services;

use App\Enums\ContestParticipantType;
use App\Enums\GroupMemberStatus;
use App\Models\Contest;
use App\Models\ContestParticipant;
use App\Models\ContestProblem;
use App\Models\ContestSubmission;
use App\Models\ContestTeam;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ContestService extends BaseService
{
    protected string $model = Contest::class;

    public function __construct(
        private readonly GroupService $groupService
    ) {
        parent::__construct();
    }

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
        $this->guardGroupAttachment($data, $author);
        $data['created_by'] = $author->id;

        return Contest::create($data);
    }

    /**
     * Update a contest, first ensuring the actor may attach it to any group named
     * in the payload (admins may attach anywhere; others only to a group they own).
     */
    public function updateForOwner(Contest $contest, array $data, User $actor): Contest
    {
        $this->guardGroupAttachment($data, $actor);

        return $this->update($contest, $data);
    }

    /**
     * A non-admin may only attach a contest to a group they own.
     */
    private function guardGroupAttachment(array $data, User $actor): void
    {
        if (! array_key_exists('group_id', $data) || $data['group_id'] === null || $actor->isAdmin()) {
            return;
        }

        $ownsGroup = Group::query()
            ->whereKey($data['group_id'])
            ->where('created_by', $actor->id)
            ->exists();

        if (! $ownsGroup) {
            throw new HttpException(403, trans('groups.not_group_owner'));
        }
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
        $this->assertGroupMember($contest, $user);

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

    /**
     * Register a team of members. Enforces one team/participation per user per
     * contest, a unique team name, and that this is a team contest.
     *
     * @param  array<int, int>  $memberIds
     */
    public function registerTeam(Contest $contest, string $name, array $memberIds, int $captainId, User $actor): ContestTeam
    {
        if (! $contest->is_team_based) {
            throw new HttpException(409, trans('contests.not_team_contest'));
        }

        // In a group contest every team member must be an accepted group member.
        if ($contest->group_id !== null) {
            $uniqueMembers = array_values(array_unique($memberIds));
            $acceptedCount = GroupMember::query()
                ->where('group_id', $contest->group_id)
                ->whereIn('user_id', $uniqueMembers)
                ->where('status', GroupMemberStatus::Accepted->value)
                ->count();

            if ($acceptedCount !== count($uniqueMembers)) {
                throw new HttpException(403, trans('groups.not_member'));
            }
        }

        return DB::transaction(function () use ($contest, $name, $memberIds, $captainId, $actor): ContestTeam {
            $alreadyIndividual = $contest->participants()
                ->whereIn('user_id', $memberIds)
                ->exists();

            $alreadyOnTeam = ContestTeam::query()
                ->where('contest_id', $contest->id)
                ->whereHas('members', fn ($q) => $q->whereIn('users.id', $memberIds))
                ->exists();

            if ($alreadyIndividual || $alreadyOnTeam) {
                throw new HttpException(409, trans('contests.member_already_participating'));
            }

            try {
                $team = ContestTeam::create([
                    'contest_id' => $contest->id,
                    'name' => $name,
                    'created_by' => $actor->id,
                ]);
            } catch (UniqueConstraintViolationException $e) {
                throw new HttpException(409, trans('contests.team_name_taken'), $e);
            }

            $attach = [];
            foreach ($memberIds as $memberId) {
                $attach[$memberId] = ['is_captain' => $memberId === $captainId];
            }
            $team->members()->attach($attach);

            $contest->participants()->create([
                'user_id' => null,
                'team_id' => $team->id,
                'type' => ContestParticipantType::Team,
            ]);

            return $team->load('members:id,name');
        });
    }

    public function isParticipant(Contest $contest, User $user): bool
    {
        return $this->participantFor($contest, $user) !== null;
    }

    /**
     * Resolve the user's participant row in a contest — their own individual
     * registration, or the team participant of a team they belong to.
     */
    public function participantFor(Contest $contest, User $user): ?ContestParticipant
    {
        $individual = $contest->participants()->where('user_id', $user->id)->first();

        if ($individual) {
            return $individual;
        }

        return $contest->participants()
            ->where('type', ContestParticipantType::Team->value)
            ->whereHas('team.members', fn ($q) => $q->where('users.id', $user->id))
            ->first();
    }

    /**
     * Ensure the user may submit right now and return their participant row.
     * Only registered participants may submit, and only while their window is
     * open — the real contest window, or their personal virtual window.
     */
    public function assertCanSubmit(Contest $contest, User $user): ContestParticipant
    {
        $participant = $this->participantFor($contest, $user);

        if (! $participant) {
            throw new HttpException(403, trans('contests.not_registered'));
        }

        if ($participant->virtual_started_at !== null) {
            $end = $participant->virtual_started_at->copy()->addMinutes($contest->durationMinutes());
            if (now()->gte($end)) {
                throw new HttpException(409, trans('contests.contest_over'));
            }

            return $participant;
        }

        if (! $contest->hasStarted()) {
            throw new HttpException(403, trans('contests.problems_locked'));
        }

        if ($contest->hasEnded()) {
            throw new HttpException(409, trans('contests.contest_over'));
        }

        return $participant;
    }

    /**
     * Start a personal virtual run: the participant gets the contest's problems
     * on their own clock (starts_at = now). Requires the contest to allow virtual
     * participation, and the user must not already participate.
     */
    public function startVirtual(Contest $contest, User $user): ContestParticipant
    {
        $this->assertGroupMember($contest, $user);

        if (! $contest->allow_virtual) {
            throw new HttpException(403, trans('contests.virtual_not_allowed'));
        }

        if ($this->participantFor($contest, $user) !== null) {
            throw new HttpException(409, trans('contests.already_registered'));
        }

        return $contest->participants()->create([
            'user_id' => $user->id,
            'type' => ContestParticipantType::Individual,
            'virtual_started_at' => now(),
        ]);
    }

    /**
     * Whether a participant's contest window is currently open — the personal
     * virtual window when virtual, else the real contest window.
     */
    public function windowOpenFor(Contest $contest, ContestParticipant $participant): bool
    {
        if ($participant->virtual_started_at !== null) {
            $end = $participant->virtual_started_at->copy()->addMinutes($contest->durationMinutes());

            return now()->gte($participant->virtual_started_at) && now()->lt($end);
        }

        return $contest->isRunning();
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

        // A participant (real or virtual) whose window is open sees the problems.
        $participant = $this->participantFor($contest, $user);
        if ($participant && $this->windowOpenFor($contest, $participant)) {
            return true;
        }

        // After the real contest ends, the problem set is public — except for a
        // group contest, which stays members-only.
        if ($contest->hasEnded()) {
            return $this->passesGroupGate($contest, $user);
        }

        return false;
    }

    /**
     * Membership gate for a group-scoped contest: only accepted members (and the
     * group owner, or an admin) may register or start a virtual run. Standalone
     * contests always pass.
     */
    private function assertGroupMember(Contest $contest, User $user): void
    {
        if (! $this->passesGroupGate($contest, $user)) {
            throw new HttpException(403, trans('groups.not_member'));
        }
    }

    private function passesGroupGate(Contest $contest, User $user): bool
    {
        if ($contest->group_id === null || $user->isAdmin()) {
            return true;
        }

        if ($this->groupService->isAcceptedMember($contest->group_id, $user)) {
            return true;
        }

        return $contest->group !== null && $contest->group->created_by === $user->id;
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
