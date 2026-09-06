<?php

use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Models\Contest;
use App\Models\ContestParticipant;
use App\Models\ContestProblem;
use App\Models\ContestSubmission;
use App\Models\Question;
use App\Models\Submission;
use App\Models\User;
use App\Services\ContestStandingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/** Register a user as an individual participant. */
function participant(Contest $contest, User $user): ContestParticipant
{
    return ContestParticipant::factory()->create([
        'contest_id' => $contest->id,
        'user_id' => $user->id,
    ]);
}

/** Record a contest submission with a given verdict at start + $minute minutes. */
function record(Contest $contest, ContestProblem $problem, ContestParticipant $p, SubmissionStatus $status, int $minute): void
{
    $submission = Submission::factory()->create([
        'user_id' => $p->user_id,
        'question_id' => $problem->question_id,
        'status' => $status,
    ]);

    ContestSubmission::create([
        'contest_id' => $contest->id,
        'contest_problem_id' => $problem->id,
        'submission_id' => $submission->id,
        'participant_id' => $p->id,
        'submitted_at' => $contest->starts_at->copy()->addMinutes($minute),
    ]);
}

function rowFor(array $standings, int $participantId): ?array
{
    return collect($standings['rows'])->firstWhere('participant.id', $participantId);
}

beforeEach(function () {
    $this->contest = Contest::factory()->create([
        'starts_at' => now()->startOfHour(),
        'ends_at' => now()->startOfHour()->addHours(3),
        'penalty_per_wrong' => 20,
    ]);
    $this->a = ContestProblem::factory()->create([
        'contest_id' => $this->contest->id,
        'question_id' => Question::factory()->create()->id,
        'alias' => 'A', 'position' => 1,
    ]);
    $this->b = ContestProblem::factory()->create([
        'contest_id' => $this->contest->id,
        'question_id' => Question::factory()->create()->id,
        'alias' => 'B', 'position' => 2,
    ]);

    $this->service = app(ContestStandingsService::class);
});

it('computes penalty as solve minutes plus 20 per rejected attempt before the solve', function () {
    $user = User::factory()->create();
    $p = participant($this->contest, $user);

    record($this->contest, $this->a, $p, SubmissionStatus::WrongAnswer, 5);
    record($this->contest, $this->a, $p, SubmissionStatus::WrongAnswer, 20);
    record($this->contest, $this->a, $p, SubmissionStatus::Accepted, 30);

    $row = rowFor($this->service->compute($this->contest), $p->id);

    expect($row['solved'])->toBe(1)
        ->and($row['penalty'])->toBe(70) // 30 + 2*20
        ->and($row['problems']['A']['is_first_solve'])->toBeTrue()
        ->and($row['problems']['A']['attempts'])->toBe(3);
});

it('does not penalize rejected attempts made after the solve', function () {
    $user = User::factory()->create();
    $p = participant($this->contest, $user);

    record($this->contest, $this->a, $p, SubmissionStatus::WrongAnswer, 15);
    record($this->contest, $this->a, $p, SubmissionStatus::Accepted, 20);
    record($this->contest, $this->a, $p, SubmissionStatus::WrongAnswer, 25); // ignored

    $row = rowFor($this->service->compute($this->contest), $p->id);

    expect($row['penalty'])->toBe(40) // 20 + 1*20
        ->and($row['problems']['A']['attempts'])->toBe(2);
});

it('ranks by problems solved, then by penalty', function () {
    $u1 = User::factory()->create();
    $u2 = User::factory()->create();
    $p1 = participant($this->contest, $u1);
    $p2 = participant($this->contest, $u2);

    // p1 solves only A quickly.
    record($this->contest, $this->a, $p1, SubmissionStatus::Accepted, 10);

    // p2 solves A (slower, after wrongs) and B.
    record($this->contest, $this->a, $p2, SubmissionStatus::WrongAnswer, 5);
    record($this->contest, $this->a, $p2, SubmissionStatus::WrongAnswer, 8);
    record($this->contest, $this->a, $p2, SubmissionStatus::Accepted, 30);
    record($this->contest, $this->b, $p2, SubmissionStatus::Accepted, 50);

    $standings = $this->service->compute($this->contest);

    expect($standings['rows'][0]['participant']['id'])->toBe($p2->id)
        ->and($standings['rows'][0]['rank'])->toBe(1)
        ->and($standings['rows'][0]['solved'])->toBe(2)
        ->and($standings['rows'][1]['participant']['id'])->toBe($p1->id)
        ->and($standings['rows'][1]['rank'])->toBe(2);
});

it('flags the first solver of each problem', function () {
    $u1 = User::factory()->create();
    $u2 = User::factory()->create();
    $p1 = participant($this->contest, $u1);
    $p2 = participant($this->contest, $u2);

    record($this->contest, $this->a, $p1, SubmissionStatus::Accepted, 40); // later
    record($this->contest, $this->a, $p2, SubmissionStatus::Accepted, 12); // earlier → first

    $standings = $this->service->compute($this->contest);

    expect(rowFor($standings, $p2->id)['problems']['A']['is_first_solve'])->toBeTrue()
        ->and(rowFor($standings, $p1->id)['problems']['A']['is_first_solve'])->toBeFalse();
});

it('ignores pending submissions when scoring', function () {
    $user = User::factory()->create();
    $p = participant($this->contest, $user);

    record($this->contest, $this->a, $p, SubmissionStatus::Pending, 10);

    $row = rowFor($this->service->compute($this->contest), $p->id);

    expect($row['solved'])->toBe(0)
        ->and($row['penalty'])->toBe(0)
        ->and($row['problems']['A']['attempts'])->toBe(0);
});

it('exposes the scoreboard over the API to any viewer of a published contest', function () {
    $viewer = User::factory()->create(['role' => UserRole::User]);
    $user = User::factory()->create();
    $p = participant($this->contest, $user);
    record($this->contest, $this->a, $p, SubmissionStatus::Accepted, 15);

    $this->actingAs($viewer)
        ->getJson("/api/contests/{$this->contest->id}/standings")
        ->assertOk()
        ->assertJsonPath('data.rows.0.solved', 1)
        ->assertJsonPath('data.rows.0.penalty', 15);
});
