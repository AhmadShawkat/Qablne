<?php

use App\Enums\UserRole;
use App\Models\Coach;
use App\Models\Question;
use App\Models\Tutorial;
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

    $this->question = Question::factory()->authoredBy($this->coach)->create();
});

$payload = [
    'body' => '## Approach\n\nUse a hash map for O(n).',
    'video_urls' => [
        ['url' => 'https://youtube.com/watch?v=abc123', 'title' => 'Full solution'],
    ],
];

it('lets any authenticated user view a tutorial on a public question', function () {
    Tutorial::factory()->create(['question_id' => $this->question->id]);

    $this->actingAs($this->regular)
        ->getJson("/api/questions/{$this->question->id}/tutorial")
        ->assertOk()
        ->assertJsonStructure([
            'success',
            'message',
            'data' => ['id', 'question_id', 'body', 'video_urls', 'author' => ['id', 'name'], 'created_at'],
        ]);
});

it('returns 404 when a viewable question has no tutorial', function () {
    $this->actingAs($this->regular)
        ->getJson("/api/questions/{$this->question->id}/tutorial")
        ->assertNotFound();
});

it('hides a tutorial on a private question from non-owners', function () {
    $private = Question::factory()->authoredBy($this->otherCoach)->private()->create();
    Tutorial::factory()->create(['question_id' => $private->id]);

    // Non-owner is blocked at the question-visibility gate.
    $this->actingAs($this->regular)
        ->getJson("/api/questions/{$private->id}/tutorial")
        ->assertForbidden();

    // Owner and admin can see it.
    $this->actingAs($this->otherCoach)
        ->getJson("/api/questions/{$private->id}/tutorial")
        ->assertOk();
    $this->actingAs($this->admin)
        ->getJson("/api/questions/{$private->id}/tutorial")
        ->assertOk();
});

it('lets a coach create a tutorial on their own question', function () use ($payload) {
    $this->actingAs($this->coach)
        ->postJson("/api/questions/{$this->question->id}/tutorial", $payload)
        ->assertCreated()
        ->assertJsonPath('data.author.id', $this->coach->id);

    $this->assertDatabaseHas('tutorials', [
        'question_id' => $this->question->id,
        'created_by' => $this->coach->id,
    ]);
});

it('forbids a coach from adding a tutorial to another coach\'s question', function () use ($payload) {
    $foreign = Question::factory()->authoredBy($this->otherCoach)->create();

    $this->actingAs($this->coach)
        ->postJson("/api/questions/{$foreign->id}/tutorial", $payload)
        ->assertForbidden();
});

it('lets an admin add a tutorial to any question', function () use ($payload) {
    $foreign = Question::factory()->authoredBy($this->otherCoach)->create();

    $this->actingAs($this->admin)
        ->postJson("/api/questions/{$foreign->id}/tutorial", $payload)
        ->assertCreated();
});

it('forbids a non-coach regular user from creating a tutorial', function () use ($payload) {
    $adminQuestion = Question::factory()->create(); // created_by null

    $this->actingAs($this->regular)
        ->postJson("/api/questions/{$adminQuestion->id}/tutorial", $payload)
        ->assertForbidden();
});

it('replaces the existing tutorial on a second POST (stays 1:1)', function () use ($payload) {
    $this->actingAs($this->coach)
        ->postJson("/api/questions/{$this->question->id}/tutorial", $payload)
        ->assertCreated();

    $this->actingAs($this->coach)
        ->postJson("/api/questions/{$this->question->id}/tutorial", ['body' => 'Rewritten body'])
        ->assertOk()
        ->assertJsonPath('data.body', 'Rewritten body');

    expect(Tutorial::where('question_id', $this->question->id)->count())->toBe(1);
});

it('validates the tutorial payload', function () {
    $this->actingAs($this->coach)
        ->postJson("/api/questions/{$this->question->id}/tutorial", [
            'video_urls' => [['url' => 'not-a-url']],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['body', 'video_urls.0.url']);
});

it('lets a coach update and delete only their own tutorial', function () {
    Tutorial::factory()->create(['question_id' => $this->question->id, 'created_by' => $this->coach->id]);

    $this->actingAs($this->coach)
        ->putJson("/api/questions/{$this->question->id}/tutorial", ['body' => 'Edited'])
        ->assertOk()
        ->assertJsonPath('data.body', 'Edited');

    $foreign = Question::factory()->authoredBy($this->otherCoach)->create();
    Tutorial::factory()->create(['question_id' => $foreign->id, 'created_by' => $this->otherCoach->id]);

    $this->actingAs($this->coach)
        ->putJson("/api/questions/{$foreign->id}/tutorial", ['body' => 'Hijack'])
        ->assertForbidden();

    $this->actingAs($this->coach)
        ->deleteJson("/api/questions/{$this->question->id}/tutorial")
        ->assertOk();

    expect(Tutorial::where('question_id', $this->question->id)->exists())->toBeFalse();
});
