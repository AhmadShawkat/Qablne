<?php

use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Models\Language;
use App\Models\Question;
use App\Models\Submission;
use App\Models\User;
use App\Models\UserSolvedQuestion;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->question = Question::factory()->create();
    $this->language = Language::factory()->create();

    $this->viewer = User::factory()->create(['role' => UserRole::User]);
    $this->author = User::factory()->create(['role' => UserRole::User]);

    // Another account's submission on the problem.
    $this->foreign = Submission::factory()->create([
        'user_id' => $this->author->id,
        'question_id' => $this->question->id,
        'language_id' => $this->language->id,
        'source_code' => 'SECRET SOLUTION',
        'status' => SubmissionStatus::Accepted,
        'time_ms' => 120,
        'memory_kb' => 2048,
    ]);
});

it('shows other users\' metadata but hides their source until the viewer solves the problem', function () {
    $response = $this->actingAs($this->viewer)
        ->getJson("/api/questions/{$this->question->id}/submissions")
        ->assertOk()
        ->assertJsonPath('data.0.user.id', $this->author->id)
        ->assertJsonPath('data.0.status', 'accepted')
        ->assertJsonPath('data.0.can_view_source', false)
        ->assertJsonMissingPath('data.0.source_code')
        ->assertJsonMissingPath('data.0.stderr');

    expect($response->json('data.0.time_ms'))->not->toBeNull();
});

it('reveals other users\' source once the viewer has solved the problem', function () {
    UserSolvedQuestion::factory()->create([
        'user_id' => $this->viewer->id,
        'question_id' => $this->question->id,
    ]);

    $this->actingAs($this->viewer)
        ->getJson("/api/questions/{$this->question->id}/submissions")
        ->assertOk()
        ->assertJsonPath('data.0.can_view_source', true)
        ->assertJsonPath('data.0.source_code', 'SECRET SOLUTION');
});

it('always lets a viewer see the source of their own submissions', function () {
    Submission::factory()->create([
        'user_id' => $this->viewer->id,
        'question_id' => $this->question->id,
        'language_id' => $this->language->id,
        'source_code' => 'MY OWN CODE',
        'status' => SubmissionStatus::WrongAnswer,
    ]);

    $response = $this->actingAs($this->viewer)
        ->getJson("/api/questions/{$this->question->id}/submissions?user_id={$this->viewer->id}")
        ->assertOk()
        ->assertJsonPath('data.0.can_view_source', true)
        ->assertJsonPath('data.0.source_code', 'MY OWN CODE');

    // ...but the other account's row (unsolved) is still gated.
    $this->actingAs($this->viewer)
        ->getJson("/api/questions/{$this->question->id}/submissions?user_id={$this->author->id}")
        ->assertOk()
        ->assertJsonPath('data.0.can_view_source', false)
        ->assertJsonMissingPath('data.0.source_code');
});

it('lets an admin see everyone\'s source', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)
        ->getJson("/api/questions/{$this->question->id}/submissions")
        ->assertOk()
        ->assertJsonPath('data.0.can_view_source', true)
        ->assertJsonPath('data.0.source_code', 'SECRET SOLUTION');
});

it('lets the question author see everyone\'s source on their own question', function () {
    $coach = User::factory()->create(['role' => UserRole::User]);
    $ownedQuestion = Question::factory()->authoredBy($coach)->create();
    Submission::factory()->create([
        'user_id' => $this->author->id,
        'question_id' => $ownedQuestion->id,
        'language_id' => $this->language->id,
        'source_code' => 'STUDENT CODE',
        'status' => SubmissionStatus::Accepted,
    ]);

    $this->actingAs($coach)
        ->getJson("/api/questions/{$ownedQuestion->id}/submissions")
        ->assertOk()
        ->assertJsonPath('data.0.can_view_source', true)
        ->assertJsonPath('data.0.source_code', 'STUDENT CODE');
});

it('filters the feed by status and by user', function () {
    Submission::factory()->create([
        'user_id' => $this->viewer->id,
        'question_id' => $this->question->id,
        'language_id' => $this->language->id,
        'status' => SubmissionStatus::WrongAnswer,
    ]);

    $this->actingAs($this->viewer)
        ->getJson("/api/questions/{$this->question->id}/submissions?status=accepted")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.user.id', $this->author->id);

    $this->actingAs($this->viewer)
        ->getJson("/api/questions/{$this->question->id}/submissions?user_id={$this->viewer->id}")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.user.id', $this->viewer->id);
});

it('rejects invalid feed filters with 422', function () {
    $this->actingAs($this->viewer)
        ->getJson("/api/questions/{$this->question->id}/submissions?status=bogus&user_id=999999")
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['status', 'user_id']);
});
