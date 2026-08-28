<?php

use App\Enums\UserRole;
use App\Jobs\GradingJob;
use App\Models\Language;
use App\Models\Question;
use App\Models\Submission;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

// php artisan test --filter=SubmissionTest
uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(AdminUserSeeder::class);
    $this->admin = User::where('email', 'qablne@gmail.com')->first();
    $this->student = User::factory()->create(['role' => UserRole::User->value]);
    $this->question = Question::factory()->create();
    $this->language = Language::factory()->create();
    $this->question->questionLanguages()->create([
        'language_id' => $this->language->id,
    ]);
});

it('allows a student to create a submission', function () {
    Queue::fake();

    $payload = [
        'language_id' => $this->language->id,
        'source_code' => 'print("hello")',
    ];

    $this->actingAs($this->student)
        ->postJson("/api/questions/{$this->question->id}/submissions", $payload)
        ->assertCreated()
        ->assertJson(['success' => true])
        ->assertJsonPath('data.status', 'pending');

    $this->assertDatabaseHas('submissions', [
        'question_id' => $this->question->id,
        'user_id' => $this->student->id,
        'language_id' => $this->language->id,
    ]);

    $submission = Submission::where('user_id', $this->student->id)->firstOrFail();
    Queue::assertPushed(
        GradingJob::class,
        fn (GradingJob $job) => $job->submission->is($submission)
    );
});

it('rejects a language that is not enabled for the question', function () {
    Queue::fake();
    $otherLanguage = Language::factory()->create();

    $this->actingAs($this->student)
        ->postJson("/api/questions/{$this->question->id}/submissions", [
            'language_id' => $otherLanguage->id,
            'source_code' => 'print("hello")',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('language_id');

    $this->assertDatabaseCount('submissions', 0);
    Queue::assertNothingPushed();
});

it('rejects an inactive language', function () {
    Queue::fake();
    $this->language->update(['is_active' => false]);

    $this->actingAs($this->student)
        ->postJson("/api/questions/{$this->question->id}/submissions", [
            'language_id' => $this->language->id,
            'source_code' => 'print("hello")',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('language_id');

    $this->assertDatabaseCount('submissions', 0);
    Queue::assertNothingPushed();
});

it('rejects question types that are not supported by the CP grader', function () {
    Queue::fake();
    $this->question->update(['question_type' => 'oop']);

    $this->actingAs($this->student)
        ->postJson("/api/questions/{$this->question->id}/submissions", [
            'language_id' => $this->language->id,
            'source_code' => 'class Solution {}',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('question');

    $this->assertDatabaseCount('submissions', 0);
    Queue::assertNothingPushed();
});

it('does not allow a non-student to create a submission', function () {
    $this->actingAs($this->admin)
        ->postJson("/api/questions/{$this->question->id}/submissions", [
            'language_id' => $this->language->id,
            'source_code' => 'print("hello")',
        ])
        ->assertForbidden();
});

it('validates required fields on create', function () {
    $this->actingAs($this->student)
        ->postJson("/api/questions/{$this->question->id}/submissions", [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['language_id', 'source_code']);
});

it('allows a student to list his own submissions for a question', function () {
    Submission::factory()->count(3)->create([
        'user_id' => $this->student->id,
        'question_id' => $this->question->id,
    ]);

    $otherStudent = User::factory()->create(['role' => UserRole::User->value]);
    Submission::factory()->create([
        'user_id' => $otherStudent->id,
        'question_id' => $this->question->id,
    ]);

    $response = $this->actingAs($this->student)
        ->getJson("/api/questions/{$this->question->id}/submissions")
        ->assertOk()
        ->assertJson(['success' => true]);

    expect($response->json('data'))->toHaveCount(3);
});

it('does not allow an admin to list submissions via student endpoint', function () {
    $this->actingAs($this->admin)
        ->getJson("/api/questions/{$this->question->id}/submissions")
        ->assertForbidden();
});

it('allows a student to view his own submission', function () {
    $submission = Submission::factory()->create([
        'user_id' => $this->student->id,
        'question_id' => $this->question->id,
    ]);

    $this->actingAs($this->student)
        ->getJson("/api/submissions/{$submission->id}")
        ->assertOk()
        ->assertJson(['success' => true]);
});

it('does not allow a student to view another student\'s submission', function () {
    $otherStudent = User::factory()->create(['role' => UserRole::User->value]);
    $submission = Submission::factory()->create([
        'user_id' => $otherStudent->id,
        'question_id' => $this->question->id,
    ]);

    $this->actingAs($this->student)
        ->getJson("/api/submissions/{$submission->id}")
        ->assertForbidden();
});

it('allows an admin to view any submission', function () {
    $submission = Submission::factory()->create([
        'user_id' => $this->student->id,
        'question_id' => $this->question->id,
    ]);

    $this->actingAs($this->admin)
        ->getJson("/api/submissions/{$submission->id}")
        ->assertOk()
        ->assertJson(['success' => true]);
});
