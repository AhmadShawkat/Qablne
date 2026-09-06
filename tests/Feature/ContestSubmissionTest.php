<?php

use App\Enums\UserRole;
use App\Jobs\GradingJob;
use App\Models\Contest;
use App\Models\ContestParticipant;
use App\Models\ContestProblem;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->coach = User::factory()->create(['role' => UserRole::User]);
    $this->regular = User::factory()->create(['role' => UserRole::User]);

    $this->contest = Contest::factory()->ownedBy($this->coach)->running()->create();
    $this->problem = ContestProblem::factory()->create([
        'contest_id' => $this->contest->id,
        'question_id' => Question::factory()->sql()->create()->id,
        'alias' => 'A',
        'position' => 1,
    ]);
});

it('lets a registered participant submit during the live window', function () {
    Queue::fake();
    ContestParticipant::factory()->create([
        'contest_id' => $this->contest->id,
        'user_id' => $this->regular->id,
    ]);

    $this->actingAs($this->regular)
        ->postJson("/api/contests/{$this->contest->id}/problems/A/submissions", [
            'source_code' => 'SELECT 1',
        ])
        ->assertCreated();

    $this->assertDatabaseHas('submissions', [
        'user_id' => $this->regular->id,
        'question_id' => $this->problem->question_id,
    ]);
    $this->assertDatabaseHas('contest_submissions', [
        'contest_id' => $this->contest->id,
        'contest_problem_id' => $this->problem->id,
    ]);
    Queue::assertPushed(GradingJob::class);
});

it('forbids submitting without registering', function () {
    Queue::fake();

    $this->actingAs($this->regular)
        ->postJson("/api/contests/{$this->contest->id}/problems/A/submissions", [
            'source_code' => 'SELECT 1',
        ])
        ->assertForbidden();

    $this->assertDatabaseCount('contest_submissions', 0);
    Queue::assertNothingPushed();
});

it('rejects submissions after the contest has ended', function () {
    Queue::fake();
    $ended = Contest::factory()->ownedBy($this->coach)->ended()->create();
    $problem = ContestProblem::factory()->create([
        'contest_id' => $ended->id,
        'question_id' => Question::factory()->sql()->create()->id,
        'alias' => 'A',
        'position' => 1,
    ]);
    ContestParticipant::factory()->create([
        'contest_id' => $ended->id,
        'user_id' => $this->regular->id,
    ]);

    $this->actingAs($this->regular)
        ->postJson("/api/contests/{$ended->id}/problems/A/submissions", [
            'source_code' => 'SELECT 1',
        ])
        ->assertStatus(409);

    Queue::assertNothingPushed();
});

it('404s when the problem letter does not exist', function () {
    Queue::fake();
    ContestParticipant::factory()->create([
        'contest_id' => $this->contest->id,
        'user_id' => $this->regular->id,
    ]);

    $this->actingAs($this->regular)
        ->postJson("/api/contests/{$this->contest->id}/problems/Z/submissions", [
            'source_code' => 'SELECT 1',
        ])
        ->assertNotFound();
});
