<?php

use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Models\Question;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

dataset('progress account roles', [
    'user' => [UserRole::User],
    'provider' => [UserRole::Provider],
    'admin' => [UserRole::Admin],
]);

/**
 * Mark a question solved for a user the same way the grading pipeline does:
 * one row per (user, question) in user_solved_questions.
 */
function markSolved(User $user, Question $question): void
{
    $user->solvedQuestions()->firstOrCreate(['question_id' => $question->id]);
}

it('rejects an unauthenticated request', function () {
    $this->getJson('/api/dashboard/progress')
        ->assertUnauthorized();
});

it('returns a valid zero summary for a brand-new account', function () {
    $user = User::factory()->create(['role' => UserRole::User]);

    $response = $this->actingAs($user)
        ->getJson('/api/dashboard/progress')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('message', 'Progress retrieved successfully')
        ->assertJsonPath('data.totals.eligible_questions', 0)
        ->assertJsonPath('data.totals.solved_questions', 0)
        ->assertJsonPath('data.totals.submissions', 0);

    // Difficulty and type breakdowns are always present, even at zero.
    expect($response->json('data.by_difficulty'))->toHaveCount(3);
    expect($response->json('data.by_type'))->toHaveCount(3);

    foreach ($response->json('data.by_difficulty') as $row) {
        expect($row['eligible'])->toBe(0)->and($row['solved'])->toBe(0);
    }
    foreach ($response->json('data.by_type') as $row) {
        expect($row['eligible'])->toBe(0)->and($row['solved'])->toBe(0);
    }
});

it('returns the standard API response envelope and full structure', function () {
    $user = User::factory()->create(['role' => UserRole::User]);

    $this->actingAs($user)
        ->getJson('/api/dashboard/progress')
        ->assertOk()
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'totals' => [
                    'eligible_questions',
                    'solved_questions',
                    'submissions',
                ],
                'by_difficulty' => [['difficulty', 'eligible', 'solved']],
                'by_type' => [['question_type', 'eligible', 'solved']],
            ],
        ]);
});

it('reports correct aggregate totals scoped to the authenticated user', function () {
    $user = User::factory()->create(['role' => UserRole::User]);

    $easy = Question::factory()->create(['difficulty' => 'easy']);
    $medium = Question::factory()->create(['difficulty' => 'medium']);
    Question::factory()->create(['difficulty' => 'hard']);

    markSolved($user, $easy);
    markSolved($user, $medium);

    // Pin submissions to an existing question so the factory does not spawn
    // extra questions and inflate the eligible total.
    Submission::factory()->count(4)->create([
        'user_id' => $user->id,
        'question_id' => $easy->id,
    ]);

    $this->actingAs($user)
        ->getJson('/api/dashboard/progress')
        ->assertOk()
        ->assertJsonPath('data.totals.eligible_questions', 3)
        ->assertJsonPath('data.totals.solved_questions', 2)
        ->assertJsonPath('data.totals.submissions', 4);
});

it('counts a repeatedly-solved question only once', function () {
    $user = User::factory()->create(['role' => UserRole::User]);
    $question = Question::factory()->create(['difficulty' => 'easy']);

    // Simulate two accepted submissions on the same question.
    Submission::factory()->create([
        'user_id' => $user->id,
        'question_id' => $question->id,
        'status' => SubmissionStatus::Accepted,
    ]);
    Submission::factory()->create([
        'user_id' => $user->id,
        'question_id' => $question->id,
        'status' => SubmissionStatus::Accepted,
    ]);
    markSolved($user, $question);
    markSolved($user, $question); // idempotent — no second solved row

    $this->assertDatabaseCount('user_solved_questions', 1);

    $this->actingAs($user)
        ->getJson('/api/dashboard/progress')
        ->assertOk()
        ->assertJsonPath('data.totals.solved_questions', 1)
        ->assertJsonPath('data.totals.submissions', 2);
});

it('does not mark a question solved from rejected or in-progress submissions', function () {
    $user = User::factory()->create(['role' => UserRole::User]);
    $question = Question::factory()->create(['difficulty' => 'medium']);

    foreach ([
        SubmissionStatus::Pending,
        SubmissionStatus::Running,
        SubmissionStatus::WrongAnswer,
        SubmissionStatus::RuntimeError,
    ] as $status) {
        Submission::factory()->create([
            'user_id' => $user->id,
            'question_id' => $question->id,
            'status' => $status,
        ]);
    }

    // No user_solved_questions row was written by any of these.
    $this->actingAs($user)
        ->getJson('/api/dashboard/progress')
        ->assertOk()
        ->assertJsonPath('data.totals.eligible_questions', 1)
        ->assertJsonPath('data.totals.solved_questions', 0)
        ->assertJsonPath('data.totals.submissions', 4);
});

it('strictly isolates progress between two accounts', function () {
    $me = User::factory()->create(['role' => UserRole::User]);
    $other = User::factory()->create(['role' => UserRole::User]);

    $mine = Question::factory()->create(['difficulty' => 'easy']);
    $theirs = Question::factory()->create(['difficulty' => 'hard']);

    markSolved($me, $mine);
    markSolved($other, $theirs);

    Submission::factory()->count(2)->create([
        'user_id' => $me->id,
        'question_id' => $mine->id,
    ]);
    Submission::factory()->count(5)->create([
        'user_id' => $other->id,
        'question_id' => $theirs->id,
    ]);

    $this->actingAs($me)
        ->getJson('/api/dashboard/progress')
        ->assertOk()
        ->assertJsonPath('data.totals.solved_questions', 1)
        ->assertJsonPath('data.totals.submissions', 2);

    $this->actingAs($other)
        ->getJson('/api/dashboard/progress')
        ->assertOk()
        ->assertJsonPath('data.totals.solved_questions', 1)
        ->assertJsonPath('data.totals.submissions', 5);
});

it('breaks eligible and solved counts down by difficulty', function () {
    $user = User::factory()->create(['role' => UserRole::User]);

    $easyA = Question::factory()->create(['difficulty' => 'easy']);
    Question::factory()->create(['difficulty' => 'easy']);
    $mediumA = Question::factory()->create(['difficulty' => 'medium']);
    Question::factory()->create(['difficulty' => 'hard']);

    markSolved($user, $easyA);
    markSolved($user, $mediumA);

    $rows = collect(
        $this->actingAs($user)
            ->getJson('/api/dashboard/progress')
            ->assertOk()
            ->json('data.by_difficulty')
    )->keyBy('difficulty');

    expect($rows['easy'])->toMatchArray(['eligible' => 2, 'solved' => 1])
        ->and($rows['medium'])->toMatchArray(['eligible' => 1, 'solved' => 1])
        ->and($rows['hard'])->toMatchArray(['eligible' => 1, 'solved' => 0]);
});

it('breaks counts down by type and excludes oop and sql from every total', function () {
    $user = User::factory()->create(['role' => UserRole::User]);

    $cp = Question::factory()->create(['difficulty' => 'easy']); // cp by default
    Question::factory()->oop()->create();
    Question::factory()->sql()->create();

    markSolved($user, $cp);

    $rows = collect(
        $this->actingAs($user)
            ->getJson('/api/dashboard/progress')
            ->assertOk()
            // Only cp questions are eligible, so the headline total is 1, not 3.
            ->assertJsonPath('data.totals.eligible_questions', 1)
            ->assertJsonPath('data.totals.solved_questions', 1)
            ->json('data.by_type')
    )->keyBy('question_type');

    expect($rows['cp'])->toMatchArray(['eligible' => 1, 'solved' => 1])
        ->and($rows['oop'])->toMatchArray(['eligible' => 0, 'solved' => 0])
        ->and($rows['sql'])->toMatchArray(['eligible' => 0, 'solved' => 0]);
});

it('lets every authenticated role read its own progress', function (UserRole $role) {
    $user = User::factory()->create(['role' => $role]);
    $question = Question::factory()->create(['difficulty' => 'easy']);
    markSolved($user, $question);

    $this->actingAs($user)
        ->getJson('/api/dashboard/progress')
        ->assertOk()
        ->assertJsonPath('data.totals.eligible_questions', 1)
        ->assertJsonPath('data.totals.solved_questions', 1);
})->with('progress account roles');
