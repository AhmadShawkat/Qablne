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
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

afterEach(fn () => Carbon::setTestNow());

function recordAt(Contest $c, ContestProblem $prob, ContestParticipant $p, SubmissionStatus $status, int $minute): void
{
    $submission = Submission::factory()->create([
        'user_id' => $p->user_id,
        'question_id' => $prob->question_id,
        'status' => $status,
    ]);

    ContestSubmission::create([
        'contest_id' => $c->id,
        'contest_problem_id' => $prob->id,
        'submission_id' => $submission->id,
        'participant_id' => $p->id,
        'submitted_at' => $c->starts_at->copy()->addMinutes($minute),
    ]);
}

function standings(): ContestStandingsService
{
    return app(ContestStandingsService::class);
}

// ── Freeze ───────────────────────────────────────────────────────────────────

it('hides post-freeze verdicts from a non-privileged viewer but not from the owner', function () {
    $t0 = Carbon::parse('2026-10-01 12:00:00');
    Carbon::setTestNow($t0);

    $owner = User::factory()->create(['role' => UserRole::User]);
    $contest = Contest::factory()->ownedBy($owner)->create([
        'starts_at' => $t0,
        'ends_at' => $t0->copy()->addMinutes(180),
        'freeze_minutes' => 30, // freeze starts at minute 150
        'penalty_per_wrong' => 20,
    ]);
    $problem = ContestProblem::factory()->create([
        'contest_id' => $contest->id,
        'question_id' => Question::factory()->create()->id,
        'alias' => 'A', 'position' => 1,
    ]);
    $p = ContestParticipant::factory()->create([
        'contest_id' => $contest->id,
        'user_id' => User::factory()->create()->id,
    ]);

    recordAt($contest, $problem, $p, SubmissionStatus::WrongAnswer, 10); // pre-freeze
    recordAt($contest, $problem, $p, SubmissionStatus::Accepted, 155);   // during freeze

    // Now inside the freeze window.
    Carbon::setTestNow($t0->copy()->addMinutes(160));

    $viewer = User::factory()->create(['role' => UserRole::User]);
    $frozen = standings()->compute($contest, $viewer);
    $cellFrozen = collect($frozen['rows'])->firstWhere('participant.id', $p->id)['problems']['A'];

    expect($frozen['frozen'])->toBeTrue()
        ->and($cellFrozen['solved'])->toBeFalse()
        ->and($cellFrozen['frozen'])->toBeTrue();

    // The owner sees the live truth.
    $live = standings()->compute($contest, $owner);
    $cellLive = collect($live['rows'])->firstWhere('participant.id', $p->id)['problems']['A'];

    expect($live['frozen'])->toBeFalse()
        ->and($cellLive['solved'])->toBeTrue();
});

it('unfreezes the scoreboard for everyone once the contest ends', function () {
    $t0 = Carbon::parse('2026-10-01 12:00:00');
    Carbon::setTestNow($t0);

    $contest = Contest::factory()->create([
        'starts_at' => $t0,
        'ends_at' => $t0->copy()->addMinutes(180),
        'freeze_minutes' => 30,
    ]);
    $problem = ContestProblem::factory()->create([
        'contest_id' => $contest->id,
        'question_id' => Question::factory()->create()->id,
        'alias' => 'A', 'position' => 1,
    ]);
    $p = ContestParticipant::factory()->create([
        'contest_id' => $contest->id,
        'user_id' => User::factory()->create()->id,
    ]);
    recordAt($contest, $problem, $p, SubmissionStatus::Accepted, 160);

    // After the contest ends.
    Carbon::setTestNow($t0->copy()->addMinutes(200));

    $viewer = User::factory()->create(['role' => UserRole::User]);
    $result = standings()->compute($contest, $viewer);

    expect($result['frozen'])->toBeFalse()
        ->and(collect($result['rows'])->firstWhere('participant.id', $p->id)['problems']['A']['solved'])->toBeTrue();
});

// ── Virtual participation ──────────────────────────────────────────────────────

it('lets a user start a virtual run only when the contest allows it', function () {
    $noVirtual = Contest::factory()->create(['allow_virtual' => false]);
    $user = User::factory()->create(['role' => UserRole::User]);

    $this->actingAs($user)
        ->postJson("/api/contests/{$noVirtual->id}/virtual/start")
        ->assertForbidden();

    $virtual = Contest::factory()->create(['allow_virtual' => true]);
    $this->actingAs($user)
        ->postJson("/api/contests/{$virtual->id}/virtual/start")
        ->assertOk();

    $this->assertDatabaseHas('contest_participants', [
        'contest_id' => $virtual->id,
        'user_id' => $user->id,
    ]);
    expect(ContestParticipant::where('contest_id', $virtual->id)->first()->virtual_started_at)->not->toBeNull();
});

it('reveals problems and accepts submissions on the virtual clock after the real contest ended', function () {
    Queue::fake();
    $t0 = Carbon::parse('2026-10-01 12:00:00');
    Carbon::setTestNow($t0);

    // A short contest that has already ended in real time.
    $contest = Contest::factory()->create([
        'allow_virtual' => true,
        'starts_at' => $t0,
        'ends_at' => $t0->copy()->addMinutes(60),
    ]);
    $problem = ContestProblem::factory()->create([
        'contest_id' => $contest->id,
        'question_id' => Question::factory()->sql()->create()->id,
        'alias' => 'A', 'position' => 1,
    ]);
    $user = User::factory()->create(['role' => UserRole::User]);

    // Two hours later, start a virtual run.
    Carbon::setTestNow($t0->copy()->addMinutes(120));
    $this->actingAs($user)->postJson("/api/contests/{$contest->id}/virtual/start")->assertOk();

    // Problems accessible and submittable within the virtual window.
    $this->actingAs($user)
        ->getJson("/api/contests/{$contest->id}/problems")
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->actingAs($user)
        ->postJson("/api/contests/{$contest->id}/problems/A/submissions", ['source_code' => 'SELECT 1'])
        ->assertCreated();

    // After the virtual window closes (start + 60m duration), submissions stop.
    Carbon::setTestNow($t0->copy()->addMinutes(200));
    $this->actingAs($user)
        ->postJson("/api/contests/{$contest->id}/problems/A/submissions", ['source_code' => 'SELECT 1'])
        ->assertStatus(409);
});

it('keeps virtual participants out of the real board and on their own', function () {
    $contest = Contest::factory()->create(['allow_virtual' => true]);
    $real = ContestParticipant::factory()->create([
        'contest_id' => $contest->id,
        'user_id' => User::factory()->create()->id,
    ]);
    $virtual = ContestParticipant::factory()->create([
        'contest_id' => $contest->id,
        'user_id' => User::factory()->create()->id,
        'virtual_started_at' => now(),
    ]);

    $realBoard = standings()->compute($contest, null, 'real');
    $virtualBoard = standings()->compute($contest, null, 'virtual');

    $realIds = collect($realBoard['rows'])->pluck('participant.id');
    $virtualIds = collect($virtualBoard['rows'])->pluck('participant.id');

    expect($realIds)->toContain($real->id)->not->toContain($virtual->id)
        ->and($virtualIds)->toContain($virtual->id)->not->toContain($real->id);
});
