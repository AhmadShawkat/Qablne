<?php

use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Models\Contest;
use App\Models\ContestParticipant;
use App\Models\ContestProblem;
use App\Models\ContestSubmission;
use App\Models\ContestTeam;
use App\Models\Question;
use App\Models\Submission;
use App\Models\User;
use App\Services\ContestStandingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->coach = User::factory()->create(['role' => UserRole::User]);
    $this->contest = Contest::factory()->ownedBy($this->coach)->teamBased()->create();
    $this->members = User::factory()->count(3)->create();
    $this->captain = $this->members->first();
});

function teamPayload($members, $captain, string $name = 'Alpha'): array
{
    return [
        'name' => $name,
        'member_ids' => $members->pluck('id')->all(),
        'captain_id' => $captain->id,
    ];
}

it('registers a team with a captain and a team participant', function () {
    $this->actingAs($this->captain)
        ->postJson("/api/contests/{$this->contest->id}/teams", teamPayload($this->members, $this->captain))
        ->assertCreated()
        ->assertJsonPath('data.name', 'Alpha')
        ->assertJsonCount(3, 'data.members');

    $team = ContestTeam::where('contest_id', $this->contest->id)->firstOrFail();

    expect($team->members()->wherePivot('is_captain', true)->first()->id)->toBe($this->captain->id);

    $this->assertDatabaseHas('contest_participants', [
        'contest_id' => $this->contest->id,
        'team_id' => $team->id,
        'type' => 'team',
        'user_id' => null,
    ]);
});

it('requires the captain to be a team member', function () {
    $outsider = User::factory()->create();

    $this->actingAs($this->captain)
        ->postJson("/api/contests/{$this->contest->id}/teams", teamPayload($this->members, $outsider))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('captain_id');
});

it('rejects a member who already participates in the contest', function () {
    // First team takes member[0] and member[1].
    $this->actingAs($this->captain)
        ->postJson("/api/contests/{$this->contest->id}/teams", [
            'name' => 'First',
            'member_ids' => [$this->members[0]->id, $this->members[1]->id],
            'captain_id' => $this->members[0]->id,
        ])->assertCreated();

    // Second team tries to reuse member[1].
    $newcomer = User::factory()->create();
    $this->actingAs($newcomer)
        ->postJson("/api/contests/{$this->contest->id}/teams", [
            'name' => 'Second',
            'member_ids' => [$newcomer->id, $this->members[1]->id],
            'captain_id' => $newcomer->id,
        ])->assertStatus(409);
});

it('rejects a duplicate team name in the same contest', function () {
    $this->actingAs($this->captain)
        ->postJson("/api/contests/{$this->contest->id}/teams", teamPayload($this->members->take(1), $this->captain, 'Dup'))
        ->assertCreated();

    $others = User::factory()->count(1)->create();
    $this->actingAs($others->first())
        ->postJson("/api/contests/{$this->contest->id}/teams", teamPayload($others, $others->first(), 'Dup'))
        ->assertStatus(409);
});

it('rejects team registration on an individual contest', function () {
    $individual = Contest::factory()->ownedBy($this->coach)->create(); // not team-based

    $this->actingAs($this->captain)
        ->postJson("/api/contests/{$individual->id}/teams", teamPayload($this->members, $this->captain))
        ->assertStatus(409);
});

it('lets a team member submit, attributing it to the team participant', function () {
    Queue::fake();
    $contest = Contest::factory()->ownedBy($this->coach)->teamBased()->running()->create();
    $problem = ContestProblem::factory()->create([
        'contest_id' => $contest->id,
        'question_id' => Question::factory()->sql()->create()->id,
        'alias' => 'A',
        'position' => 1,
    ]);
    $members = User::factory()->count(2)->create();

    $this->actingAs($members->first())
        ->postJson("/api/contests/{$contest->id}/teams", [
            'name' => 'Runners',
            'member_ids' => $members->pluck('id')->all(),
            'captain_id' => $members->first()->id,
        ])->assertCreated();

    $teamParticipant = ContestParticipant::where('contest_id', $contest->id)->where('type', 'team')->firstOrFail();

    // The *second* member (not the captain) submits.
    $this->actingAs($members->last())
        ->postJson("/api/contests/{$contest->id}/problems/A/submissions", ['source_code' => 'SELECT 1'])
        ->assertCreated();

    $this->assertDatabaseHas('contest_submissions', [
        'contest_id' => $contest->id,
        'participant_id' => $teamParticipant->id,
    ]);
});

it('shows team participants on the standings', function () {
    $contest = Contest::factory()->ownedBy($this->coach)->teamBased()->running()->create();
    $problem = ContestProblem::factory()->create([
        'contest_id' => $contest->id,
        'question_id' => Question::factory()->create()->id,
        'alias' => 'A',
        'position' => 1,
    ]);
    $members = User::factory()->count(2)->create();

    $this->actingAs($members->first())
        ->postJson("/api/contests/{$contest->id}/teams", [
            'name' => 'Wolves',
            'member_ids' => $members->pluck('id')->all(),
            'captain_id' => $members->first()->id,
        ])->assertCreated();

    $participant = ContestParticipant::where('contest_id', $contest->id)->where('type', 'team')->firstOrFail();
    $submission = Submission::factory()->create([
        'user_id' => $members->first()->id,
        'question_id' => $problem->question_id,
        'status' => SubmissionStatus::Accepted,
    ]);
    ContestSubmission::create([
        'contest_id' => $contest->id,
        'contest_problem_id' => $problem->id,
        'submission_id' => $submission->id,
        'participant_id' => $participant->id,
        'submitted_at' => $contest->starts_at->copy()->addMinutes(20),
    ]);

    $standings = app(ContestStandingsService::class)->compute($contest);

    expect($standings['rows'][0]['participant']['type'])->toBe('team')
        ->and($standings['rows'][0]['participant']['team']['name'])->toBe('Wolves')
        ->and($standings['rows'][0]['solved'])->toBe(1);
});
