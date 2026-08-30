<?php

use App\Enums\UserRole;
use App\Jobs\GradingJob;
use App\Models\Language;
use App\Models\Question;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

dataset('submission-capable roles', [
    'user' => [UserRole::User],
    'provider' => [UserRole::Provider],
    'admin' => [UserRole::Admin],
]);

dataset('non-admin submission roles', [
    'user' => [UserRole::User],
    'provider' => [UserRole::Provider],
]);

dataset('unsupported submission role and type combinations', [
    'user OOP' => [UserRole::User, 'oop'],
    'user SQL' => [UserRole::User, 'sql'],
    'provider OOP' => [UserRole::Provider, 'oop'],
    'provider SQL' => [UserRole::Provider, 'sql'],
    'admin OOP' => [UserRole::Admin, 'oop'],
    'admin SQL' => [UserRole::Admin, 'sql'],
]);

beforeEach(function () {
    $this->question = Question::factory()->create();
    $this->language = Language::factory()->create();
    $this->question->questionLanguages()->create([
        'language_id' => $this->language->id,
    ]);
    $this->submissionKeys = [
        'id',
        'question_id',
        'language_id',
        'source_code',
        'status',
        'time_ms',
        'memory_kb',
        'stderr',
        'created_at',
    ];
});

it('allows every authenticated role to create its own CP submission', function (UserRole $role) {
    Queue::fake();
    $actor = User::factory()->create(['role' => $role]);

    $response = $this->actingAs($actor)
        ->postJson("/api/questions/{$this->question->id}/submissions", [
            'language_id' => $this->language->id,
            'source_code' => 'print("hello")',
        ])
        ->assertCreated()
        ->assertJson(['success' => true])
        ->assertJsonPath('data.status', 'pending');

    expect(array_keys($response->json('data')))->toBe($this->submissionKeys);

    $submission = Submission::where('user_id', $actor->id)->firstOrFail();

    expect($submission->question_id)->toBe($this->question->id)
        ->and($submission->language_id)->toBe($this->language->id);

    Queue::assertPushed(
        GradingJob::class,
        fn (GradingJob $job) => $job->submission->is($submission)
    );
})->with('submission-capable roles');

it('accepts the frontend language id and source code request with the established shape', function () {
    Queue::fake();
    $actor = User::factory()->create(['role' => UserRole::User]);
    $sourceCode = <<<'CPP'
#include <bits/stdc++.h>
using namespace std;
int main() {
    int x, y;
    cin >> x >> y;
    cout << x + y;
}
CPP;

    $response = $this->actingAs($actor)
        ->postJson("/api/questions/{$this->question->id}/submissions", [
            'language_id' => $this->language->id,
            'source_code' => $sourceCode,
        ])
        ->assertCreated()
        ->assertJsonPath('data.language_id', $this->language->id)
        ->assertJsonPath('data.source_code', $sourceCode)
        ->assertJsonPath('data.status', 'pending');

    expect(array_keys($response->json('data')))->toBe($this->submissionKeys);
    $this->assertDatabaseHas('submissions', [
        'user_id' => $actor->id,
        'question_id' => $this->question->id,
        'language_id' => $this->language->id,
        'source_code' => $sourceCode,
    ]);
});

it('rejects unauthenticated submission creation', function () {
    Queue::fake();

    $this->postJson("/api/questions/{$this->question->id}/submissions", [
        'language_id' => $this->language->id,
        'source_code' => 'print("hello")',
    ])->assertUnauthorized();

    $this->assertDatabaseCount('submissions', 0);
    Queue::assertNothingPushed();
});

it('rejects a language that is not enabled for the question for every role', function (UserRole $role) {
    Queue::fake();
    $actor = User::factory()->create(['role' => $role]);
    $otherLanguage = Language::factory()->create();

    $this->actingAs($actor)
        ->postJson("/api/questions/{$this->question->id}/submissions", [
            'language_id' => $otherLanguage->id,
            'source_code' => 'print("hello")',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('language_id');

    $this->assertDatabaseCount('submissions', 0);
    Queue::assertNothingPushed();
})->with('submission-capable roles');

it('rejects an inactive language for every role', function (UserRole $role) {
    Queue::fake();
    $actor = User::factory()->create(['role' => $role]);
    $this->language->update(['is_active' => false]);

    $this->actingAs($actor)
        ->postJson("/api/questions/{$this->question->id}/submissions", [
            'language_id' => $this->language->id,
            'source_code' => 'print("hello")',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('language_id');

    $this->assertDatabaseCount('submissions', 0);
    Queue::assertNothingPushed();
})->with('submission-capable roles');

it('rejects unsupported OOP and SQL submissions for every role', function (
    UserRole $role,
    string $questionType
) {
    Queue::fake();
    $actor = User::factory()->create(['role' => $role]);
    $this->question->update(['question_type' => $questionType]);

    $this->actingAs($actor)
        ->postJson("/api/questions/{$this->question->id}/submissions", [
            'language_id' => $this->language->id,
            'source_code' => 'unsupported submission',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('question');

    $this->assertDatabaseCount('submissions', 0);
    Queue::assertNothingPushed();
})->with('unsupported submission role and type combinations');

it('preserves required field validation for every role', function (UserRole $role) {
    $actor = User::factory()->create(['role' => $role]);

    $this->actingAs($actor)
        ->postJson("/api/questions/{$this->question->id}/submissions", [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['language_id', 'source_code']);
})->with('submission-capable roles');

it('rejects source code over the shared execution limit', function () {
    $actor = User::factory()->create(['role' => UserRole::User]);

    $this->actingAs($actor)
        ->postJson("/api/questions/{$this->question->id}/submissions", [
            'language_id' => $this->language->id,
            'source_code' => str_repeat('x', 65_536),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('source_code');
});

it('does not accept piston language in place of language id', function () {
    $actor = User::factory()->create(['role' => UserRole::User]);

    $this->actingAs($actor)
        ->postJson("/api/questions/{$this->question->id}/submissions", [
            'piston_language' => $this->language->piston_language,
            'source_code' => 'print("hello")',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('language_id');
});

it('lists only the authenticated accounts paginated question history', function (UserRole $role) {
    $actor = User::factory()->create(['role' => $role]);
    $otherAccount = User::factory()->create();
    $ownSubmissions = Submission::factory()->count(3)->create([
        'user_id' => $actor->id,
        'question_id' => $this->question->id,
        'language_id' => $this->language->id,
    ]);
    $otherSubmission = Submission::factory()->create([
        'user_id' => $otherAccount->id,
        'question_id' => $this->question->id,
        'language_id' => $this->language->id,
    ]);

    $response = $this->actingAs($actor)
        ->getJson("/api/questions/{$this->question->id}/submissions?per_page=2&page=1")
        ->assertOk()
        ->assertJson(['success' => true])
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.current_page', 1)
        ->assertJsonPath('meta.per_page', 2)
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonPath('meta.from', 1)
        ->assertJsonPath('meta.to', 2);

    $returnedIds = collect($response->json('data'))->pluck('id');

    expect($returnedIds->all())->toBe($ownSubmissions->sortByDesc('id')->take(2)->pluck('id')->values()->all())
        ->and($returnedIds)->not->toContain($otherSubmission->id);

    foreach ($response->json('data') as $submission) {
        expect(array_keys($submission))->toBe($this->submissionKeys);
    }
})->with('submission-capable roles');

it('rejects unauthenticated question submission history access', function () {
    $this->getJson("/api/questions/{$this->question->id}/submissions")
        ->assertUnauthorized();
});

it('allows users and providers to view their own individual submission', function (UserRole $role) {
    $actor = User::factory()->create(['role' => $role]);
    $submission = Submission::factory()->create([
        'user_id' => $actor->id,
        'question_id' => $this->question->id,
        'language_id' => $this->language->id,
    ]);

    $response = $this->actingAs($actor)
        ->getJson("/api/submissions/{$submission->id}")
        ->assertOk()
        ->assertJson(['success' => true]);

    expect(array_keys($response->json('data')))->toBe($this->submissionKeys);
})->with('non-admin submission roles');

it('does not allow a non-admin to view another accounts submission', function (UserRole $role) {
    $actor = User::factory()->create(['role' => $role]);
    $submission = Submission::factory()->create([
        'user_id' => User::factory(),
        'question_id' => $this->question->id,
        'language_id' => $this->language->id,
    ]);

    $this->actingAs($actor)
        ->getJson("/api/submissions/{$submission->id}")
        ->assertForbidden();
})->with('non-admin submission roles');

it('allows an admin to view any individual submission', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $submission = Submission::factory()->create([
        'user_id' => User::factory(),
        'question_id' => $this->question->id,
        'language_id' => $this->language->id,
    ]);

    $this->actingAs($admin)
        ->getJson("/api/submissions/{$submission->id}")
        ->assertOk()
        ->assertJson(['success' => true]);
});

it('rejects unauthenticated individual submission access', function () {
    $submission = Submission::factory()->create([
        'question_id' => $this->question->id,
        'language_id' => $this->language->id,
    ]);

    $this->getJson("/api/submissions/{$submission->id}")
        ->assertUnauthorized();
});
