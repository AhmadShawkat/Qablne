<?php

use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Models\Contest;
use App\Models\ContestParticipant;
use App\Models\ContestProblem;
use App\Models\ContestSubmission;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\Question;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Register a user as an individual participant of the contest.
 */
function enroll(Contest $contest, User $user): ContestParticipant
{
    return ContestParticipant::factory()->create([
        'contest_id' => $contest->id,
        'user_id' => $user->id,
    ]);
}

/**
 * Seed one judged verdict for a participant on a problem at `minute` minutes
 * after the contest start. Verdicts are seeded directly (not submitted through
 * the API) because real grading runs asynchronously through the Piston sandbox;
 * the standings engine only reads the final submission status.
 */
function recordVerdict(Contest $contest, ContestProblem $problem, ContestParticipant $p, SubmissionStatus $status, int $minute): void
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

beforeEach(function () {
    $this->owner = User::factory()->create(['name' => 'owner_coach']);
    $this->admin = User::factory()->create(['name' => 'admin_user', 'role' => UserRole::Admin]);
    $this->outsider = User::factory()->create(['name' => 'outsider']);

    $this->alice = User::factory()->create(['name' => 'alice']);
    $this->bob = User::factory()->create(['name' => 'bob']);
    $this->carol = User::factory()->create(['name' => 'carol']);
    $this->dave = User::factory()->create(['name' => 'dave']);

    // Private group owned by the coach; the four contestants are accepted members.
    $this->group = Group::factory()->private()->ownedBy($this->owner)->create();
    foreach ([$this->alice, $this->bob, $this->carol, $this->dave] as $member) {
        GroupMember::factory()->accepted()->create([
            'group_id' => $this->group->id,
            'user_id' => $member->id,
        ]);
    }

    // Private, published contest scoped to the group and currently running.
    $this->contest = Contest::factory()->create([
        'created_by' => $this->owner->id,
        'group_id' => $this->group->id,
        'starts_at' => now()->startOfHour(),
        'ends_at' => now()->startOfHour()->addHours(3),
        'penalty_per_wrong' => 20,
        'freeze_minutes' => 0,
        'allow_virtual' => false,
        'status' => 'published',
    ]);

    // Three private CP problems (A/B/C) authored by the owner, plus a private SQL
    // problem (S) used only to prove the submission endpoint is locked.
    $makeProblem = function (string $alias, int $position, bool $sql = false) {
        $factory = Question::factory()->private()->authoredBy($this->owner);
        $question = ($sql ? $factory->sql() : $factory)->create();

        return ContestProblem::factory()->create([
            'contest_id' => $this->contest->id,
            'question_id' => $question->id,
            'alias' => $alias,
            'position' => $position,
        ]);
    };

    $this->pA = $makeProblem('A', 1);
    $this->pB = $makeProblem('B', 2);
    $this->pC = $makeProblem('C', 3);
    $this->pS = $makeProblem('S', 4, sql: true);
    $this->privateQuestionId = $this->pA->question_id;
});

it('keeps the private group, contest, problems, standings, questions, and submissions off-limits to non-members', function () {
    // Unauthenticated requests are rejected before any policy runs.
    $this->getJson("/api/contests/{$this->contest->id}")->assertUnauthorized();

    // Route-model binding resolves the records, but every policy/service gate
    // denies a non-member with 403.
    $this->actingAs($this->outsider)->getJson("/api/groups/{$this->group->id}")->assertForbidden();
    $this->actingAs($this->outsider)->getJson("/api/contests/{$this->contest->id}")->assertForbidden();
    $this->actingAs($this->outsider)->getJson("/api/contests/{$this->contest->id}/problems")->assertForbidden();
    $this->actingAs($this->outsider)->getJson("/api/contests/{$this->contest->id}/problems/A")->assertForbidden();
    $this->actingAs($this->outsider)->getJson("/api/contests/{$this->contest->id}/standings")->assertForbidden();
    $this->actingAs($this->outsider)->postJson("/api/contests/{$this->contest->id}/register")->assertForbidden();
    $this->actingAs($this->outsider)->postJson("/api/contests/{$this->contest->id}/virtual/start")->assertForbidden();
    $this->actingAs($this->outsider)
        ->postJson("/api/contests/{$this->contest->id}/problems/S/submissions", ['source_code' => 'SELECT 1'])
        ->assertForbidden();

    // The private questions are never reachable through the public questions API,
    // not even for an accepted group member (that endpoint ignores membership).
    $this->actingAs($this->outsider)->getJson("/api/questions/{$this->privateQuestionId}")->assertForbidden();
    $this->actingAs($this->alice)->getJson("/api/questions/{$this->privateQuestionId}")->assertForbidden();
});

it('lets the owner, an admin, and registered members reach the private contest and its problems', function () {
    // Owner and admin always see the contest and its standings.
    $this->actingAs($this->owner)->getJson("/api/contests/{$this->contest->id}")->assertOk();
    $this->actingAs($this->admin)->getJson("/api/contests/{$this->contest->id}/standings")->assertOk();

    // Owner (author) and admin can read the private question directly.
    $this->actingAs($this->owner)->getJson("/api/questions/{$this->privateQuestionId}")->assertOk();
    $this->actingAs($this->admin)->getJson("/api/questions/{$this->privateQuestionId}")->assertOk();

    // A member who has not registered cannot open the problems mid-contest...
    $this->actingAs($this->alice)->getJson("/api/contests/{$this->contest->id}/problems")->assertForbidden();

    // ...but registration is allowed for members, and then the problem set unlocks.
    $this->actingAs($this->alice)->postJson("/api/contests/{$this->contest->id}/register")->assertOk();
    $this->actingAs($this->alice)->getJson("/api/contests/{$this->contest->id}/problems")
        ->assertOk()
        ->assertJsonCount(4, 'data');

    // The private statement is revealed through the contest path to a participant,
    // while the public questions endpoint still forbids it.
    $this->actingAs($this->alice)->getJson("/api/contests/{$this->contest->id}/problems/A")->assertOk();
    $this->actingAs($this->alice)->getJson("/api/questions/{$this->privateQuestionId}")->assertForbidden();
});

it('computes ICPC standings correctly: penalties, first-solve, ties, and ignored verdicts', function () {
    $alice = enroll($this->contest, $this->alice);
    $bob = enroll($this->contest, $this->bob);
    $carol = enroll($this->contest, $this->carol);
    $dave = enroll($this->contest, $this->dave);

    // Problem A — Bob solves first at 10; Alice solves at 20 after two failures.
    recordVerdict($this->contest, $this->pA, $bob, SubmissionStatus::Accepted, 10);
    recordVerdict($this->contest, $this->pA, $bob, SubmissionStatus::WrongAnswer, 70); // after AC → ignored
    recordVerdict($this->contest, $this->pA, $alice, SubmissionStatus::WrongAnswer, 5);
    recordVerdict($this->contest, $this->pA, $alice, SubmissionStatus::CompileError, 10);
    recordVerdict($this->contest, $this->pA, $alice, SubmissionStatus::Accepted, 20);
    recordVerdict($this->contest, $this->pA, $dave, SubmissionStatus::Accepted, 55);

    // Problem B — Alice first at 15; Dave at 20; Carol at 30.
    recordVerdict($this->contest, $this->pB, $alice, SubmissionStatus::Accepted, 15);
    recordVerdict($this->contest, $this->pB, $dave, SubmissionStatus::Accepted, 20);
    recordVerdict($this->contest, $this->pB, $carol, SubmissionStatus::Accepted, 30);

    // Problem C — Carol solves at 60 (one wrong, one ignored pending); Bob never solves.
    recordVerdict($this->contest, $this->pC, $carol, SubmissionStatus::WrongAnswer, 50);
    recordVerdict($this->contest, $this->pC, $carol, SubmissionStatus::Pending, 55); // ignored
    recordVerdict($this->contest, $this->pC, $carol, SubmissionStatus::Accepted, 60);
    recordVerdict($this->contest, $this->pC, $bob, SubmissionStatus::WrongAnswer, 40);
    recordVerdict($this->contest, $this->pC, $bob, SubmissionStatus::Running, 45); // ignored
    recordVerdict($this->contest, $this->pC, $bob, SubmissionStatus::WrongAnswer, 46);
    recordVerdict($this->contest, $this->pC, $alice, SubmissionStatus::Pending, 25); // ignored, never solved

    $response = $this->actingAs($this->alice)
        ->getJson("/api/contests/{$this->contest->id}/standings")
        ->assertOk()
        ->assertJsonPath('data.frozen', false)
        ->assertJsonPath('data.penalty_per_wrong', 20);

    $rows = $response->json('data.rows');
    expect($rows)->toHaveCount(4);

    // Expected totals:
    //   Alice: A(20 + 2*20=60) + B(15) = 2 solved, 75 penalty
    //   Dave:  A(55) + B(20)           = 2 solved, 75 penalty
    //   Carol: B(30) + C(60 + 20=80)   = 2 solved, 110 penalty
    //   Bob:   A(10)                   = 1 solved, 10 penalty
    // Ranking: solved desc, penalty asc, last-solve asc, id asc.
    // Alice & Dave tie on (2, 75) so they SHARE rank 1; the next rank is 3, not 2.
    expect($rows[0]['participant']['user']['name'])->toBe('alice')
        ->and($rows[0]['solved'])->toBe(2)
        ->and($rows[0]['penalty'])->toBe(75)
        ->and($rows[0]['rank'])->toBe(1);

    expect($rows[1]['participant']['user']['name'])->toBe('dave')
        ->and($rows[1]['solved'])->toBe(2)
        ->and($rows[1]['penalty'])->toBe(75)
        ->and($rows[1]['rank'])->toBe(1);

    expect($rows[2]['participant']['user']['name'])->toBe('carol')
        ->and($rows[2]['solved'])->toBe(2)
        ->and($rows[2]['penalty'])->toBe(110)
        ->and($rows[2]['rank'])->toBe(3);

    expect($rows[3]['participant']['user']['name'])->toBe('bob')
        ->and($rows[3]['solved'])->toBe(1)
        ->and($rows[3]['penalty'])->toBe(10)
        ->and($rows[3]['rank'])->toBe(4);

    // Per-cell ICPC detail.
    // Alice A: two failures + AC@20 → 3 attempts, solved at 20, not first.
    expect($rows[0]['problems']['A'])->toMatchArray([
        'attempts' => 3, 'solved' => true, 'solve_time' => 20, 'is_first_solve' => false, 'frozen' => false,
    ]);
    // Alice B: clean AC@15 and the first solve of B.
    expect($rows[0]['problems']['B'])->toMatchArray([
        'attempts' => 1, 'solved' => true, 'solve_time' => 15, 'is_first_solve' => true,
    ]);
    // Alice C: only a pending submission → not counted at all.
    expect($rows[0]['problems']['C'])->toMatchArray([
        'attempts' => 0, 'solved' => false, 'solve_time' => null, 'is_first_solve' => false,
    ]);
    // Bob A: AC@10 is the first solve; the later wrong@70 is ignored (still 1 attempt).
    expect($rows[3]['problems']['A'])->toMatchArray([
        'attempts' => 1, 'solved' => true, 'solve_time' => 10, 'is_first_solve' => true,
    ]);
    // Bob C: two wrongs (the running verdict is ignored), never solved.
    expect($rows[3]['problems']['C'])->toMatchArray([
        'attempts' => 2, 'solved' => false, 'solve_time' => null,
    ]);
    // Carol C: one wrong (pending ignored) + AC@60 → 2 attempts, first (only) solver.
    expect($rows[2]['problems']['C'])->toMatchArray([
        'attempts' => 2, 'solved' => true, 'solve_time' => 60, 'is_first_solve' => true,
    ]);
});
