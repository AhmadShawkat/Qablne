<?php

use App\Enums\UserRole;
use App\Models\Coach;
use App\Models\Contest;
use App\Models\ContestParticipant;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->coach = User::factory()->create(['role' => UserRole::User]);
    Coach::factory()->create(['user_id' => $this->coach->id]);

    $this->otherCoach = User::factory()->create(['role' => UserRole::User]);
    Coach::factory()->create(['user_id' => $this->otherCoach->id]);

    $this->admin = User::factory()->create(['role' => UserRole::Admin]);
    $this->regular = User::factory()->create(['role' => UserRole::User]);
});

function contestPayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Autumn Cup',
        'starts_at' => now()->addDay()->toISOString(),
        'ends_at' => now()->addDay()->addHours(3)->toISOString(),
    ], $overrides);
}

it('lets a coach create a contest and forbids a non-coach', function () {
    $this->actingAs($this->coach)
        ->postJson('/api/contests', contestPayload(['status' => 'published']))
        ->assertCreated()
        ->assertJsonPath('data.title', 'Autumn Cup');

    $this->assertDatabaseHas('contests', ['title' => 'Autumn Cup', 'created_by' => $this->coach->id]);

    $this->actingAs($this->regular)
        ->postJson('/api/contests', contestPayload())
        ->assertForbidden();
});

it('validates contest timing', function () {
    $this->actingAs($this->coach)
        ->postJson('/api/contests', [
            'title' => 'Bad',
            'starts_at' => now()->addDay()->toISOString(),
            'ends_at' => now()->addHour()->toISOString(), // before start
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('ends_at');

    $this->actingAs($this->coach)
        ->postJson('/api/contests', contestPayload([
            'freeze_minutes' => 10_000, // longer than the 3h contest
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('freeze_minutes');
});

it('lists published contests to everyone but hides drafts from non-owners', function () {
    Contest::factory()->ownedBy($this->otherCoach)->create(['title' => 'Live one']);
    Contest::factory()->ownedBy($this->otherCoach)->draft()->create(['title' => 'Draft one']);

    $response = $this->actingAs($this->regular)->getJson('/api/contests')->assertOk();
    $titles = collect($response->json('data'))->pluck('title');

    expect($titles)->toContain('Live one')->not->toContain('Draft one');
});

it('shows a draft only to its owner and admin', function () {
    $draft = Contest::factory()->ownedBy($this->otherCoach)->draft()->create();

    $this->actingAs($this->otherCoach)->getJson("/api/contests/{$draft->id}")->assertOk();
    $this->actingAs($this->admin)->getJson("/api/contests/{$draft->id}")->assertOk();
    $this->actingAs($this->regular)->getJson("/api/contests/{$draft->id}")->assertForbidden();
});

it('adds problems with auto-assigned aliases and rejects duplicates', function () {
    $contest = Contest::factory()->ownedBy($this->coach)->create();
    $q1 = Question::factory()->create();
    $q2 = Question::factory()->create();

    $this->actingAs($this->coach)
        ->postJson("/api/contests/{$contest->id}/problems", ['question_id' => $q1->id])
        ->assertCreated()
        ->assertJsonPath('data.alias', 'A');

    $this->actingAs($this->coach)
        ->postJson("/api/contests/{$contest->id}/problems", ['question_id' => $q2->id])
        ->assertCreated()
        ->assertJsonPath('data.alias', 'B');

    // Duplicate question → 409.
    $this->actingAs($this->coach)
        ->postJson("/api/contests/{$contest->id}/problems", ['question_id' => $q1->id])
        ->assertStatus(409);
});

it('forbids a non-owner from adding problems', function () {
    $contest = Contest::factory()->ownedBy($this->coach)->create();
    $q = Question::factory()->create();

    $this->actingAs($this->otherCoach)
        ->postJson("/api/contests/{$contest->id}/problems", ['question_id' => $q->id])
        ->assertForbidden();
});

it('forbids adding a private question the coach cannot see', function () {
    $contest = Contest::factory()->ownedBy($this->coach)->create();
    $foreignPrivate = Question::factory()->authoredBy($this->otherCoach)->private()->create();

    $this->actingAs($this->coach)
        ->postJson("/api/contests/{$contest->id}/problems", ['question_id' => $foreignPrivate->id])
        ->assertForbidden();
});

it('registers an individual and rejects duplicates and team contests', function () {
    $contest = Contest::factory()->ownedBy($this->coach)->create();

    $this->actingAs($this->regular)
        ->postJson("/api/contests/{$contest->id}/register")
        ->assertOk();

    $this->assertDatabaseHas('contest_participants', [
        'contest_id' => $contest->id,
        'user_id' => $this->regular->id,
        'type' => 'individual',
    ]);

    // Duplicate registration → 409.
    $this->actingAs($this->regular)
        ->postJson("/api/contests/{$contest->id}/register")
        ->assertStatus(409);

    // Team contest rejects individual registration → 409.
    $team = Contest::factory()->ownedBy($this->coach)->teamBased()->create();
    $this->actingAs($this->regular)
        ->postJson("/api/contests/{$team->id}/register")
        ->assertStatus(409);
});

it('cannot register for a draft or an ended contest', function () {
    $draft = Contest::factory()->ownedBy($this->coach)->draft()->create();
    $ended = Contest::factory()->ownedBy($this->coach)->ended()->create();

    $this->actingAs($this->regular)->postJson("/api/contests/{$draft->id}/register")->assertForbidden();
    $this->actingAs($this->regular)->postJson("/api/contests/{$ended->id}/register")->assertForbidden();
});

it('locks problems before the contest starts, even for a registrant', function () {
    $contest = Contest::factory()->ownedBy($this->coach)->create(); // starts tomorrow
    $q = Question::factory()->create();
    $contest->problems()->create(['question_id' => $q->id, 'alias' => 'A', 'position' => 1, 'points' => 1]);
    ContestParticipant::factory()->create([
        'contest_id' => $contest->id,
        'user_id' => $this->regular->id,
    ]);

    $this->actingAs($this->regular)
        ->getJson("/api/contests/{$contest->id}/problems")
        ->assertForbidden();

    // Owner can always see them.
    $this->actingAs($this->coach)
        ->getJson("/api/contests/{$contest->id}/problems")
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

it('reveals a private problem to a registered participant during the live window', function () {
    $contest = Contest::factory()->ownedBy($this->coach)->running()->create();
    $private = Question::factory()->authoredBy($this->coach)->private()->create([
        'statement' => 'Secret contest statement',
    ]);
    $contest->problems()->create(['question_id' => $private->id, 'alias' => 'A', 'position' => 1, 'points' => 1]);

    // Not registered → locked.
    $this->actingAs($this->regular)
        ->getJson("/api/contests/{$contest->id}/problems/A")
        ->assertForbidden();

    // Register, then the private statement is revealed inside the contest.
    ContestParticipant::factory()->create([
        'contest_id' => $contest->id,
        'user_id' => $this->regular->id,
    ]);

    $this->actingAs($this->regular)
        ->getJson("/api/contests/{$contest->id}/problems/A")
        ->assertOk()
        ->assertJsonPath('data.alias', 'A')
        ->assertJsonPath('data.question.statement', 'Secret contest statement');
});

it('opens the problem set to everyone once the contest has ended', function () {
    $contest = Contest::factory()->ownedBy($this->coach)->ended()->create();
    $q = Question::factory()->create();
    $contest->problems()->create(['question_id' => $q->id, 'alias' => 'A', 'position' => 1, 'points' => 1]);

    // A non-registered outsider can view problems after the contest ends.
    $this->actingAs($this->regular)
        ->getJson("/api/contests/{$contest->id}/problems")
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

it('lets the owner remove a contest problem', function () {
    $contest = Contest::factory()->ownedBy($this->coach)->create();
    $q = Question::factory()->create();
    $contest->problems()->create(['question_id' => $q->id, 'alias' => 'A', 'position' => 1, 'points' => 1]);

    $this->actingAs($this->coach)
        ->deleteJson("/api/contests/{$contest->id}/problems/A")
        ->assertOk();

    $this->assertDatabaseMissing('contest_problems', ['contest_id' => $contest->id, 'alias' => 'A']);
});
