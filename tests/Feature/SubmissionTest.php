<?php

use App\Enums\UserRole;
use App\Models\Language;
use App\Models\Question;
use App\Models\Submission;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
//php artisan test --filter=SubmissionTest
uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(AdminUserSeeder::class);
    $this->admin    = User::where('email', 'qablne@gmail.com')->first();
    $this->student  = User::factory()->create(['role' => UserRole::User->value]);
    $this->question = Question::factory()->create();
    $this->language = Language::factory()->create();
});

it('allows a student to create a submission', function () {
    $payload = [
        'language_id' => $this->language->id,
        'source_code' => 'print("hello")',
    ];

    $this->actingAs($this->student)
        ->postJson("/api/questions/{$this->question->id}/submissions", $payload)
        ->assertCreated()
        ->assertJson(['success' => true]);

    $this->assertDatabaseHas('submissions', [
        'question_id' => $this->question->id,
        'user_id'     => $this->student->id,
        'language_id' => $this->language->id,
    ]);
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
        'user_id'     => $this->student->id,
        'question_id' => $this->question->id,
    ]);

    $otherStudent = User::factory()->create(['role' => UserRole::User->value]);
    Submission::factory()->create([
        'user_id'     => $otherStudent->id,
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
        'user_id'     => $this->student->id,
        'question_id' => $this->question->id,
    ]);

    $this->actingAs($this->student)
        ->getJson("/api/submissions/{$submission->id}")
        ->assertOk()
        ->assertJson(['success' => true]);
});

it('does not allow a student to view another student\'s submission', function () {
    $otherStudent = User::factory()->create(['role' => UserRole::User->value]);
    $submission   = Submission::factory()->create([
        'user_id'     => $otherStudent->id,
        'question_id' => $this->question->id,
    ]);

    $this->actingAs($this->student)
        ->getJson("/api/submissions/{$submission->id}")
        ->assertForbidden();
});

it('allows an admin to view any submission', function () {
    $submission = Submission::factory()->create([
        'user_id'     => $this->student->id,
        'question_id' => $this->question->id,
    ]);

    $this->actingAs($this->admin)
        ->getJson("/api/submissions/{$submission->id}")
        ->assertOk()
        ->assertJson(['success' => true]);
});
