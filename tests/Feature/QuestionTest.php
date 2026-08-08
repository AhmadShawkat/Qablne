<?php

use App\Models\Language;
use App\Models\Question;
use App\Models\User;
use App\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);
//php artisan test --filter=QuestionTest

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => UserRole::Admin]);
    $this->language = Language::factory()->create();
});

// ----------------------------------------------------------------------------
// Index (list questions)
// ----------------------------------------------------------------------------
it('any authenticated user can list questions', function () {
    $user = User::factory()->create(['role' => UserRole::User]);
    Question::factory()->count(3)->create();

    $this->actingAs($user)
        ->getJson('/api/questions')
        ->assertOk()
        ->assertJsonCount(3, 'data');
});

it('unauthenticated user cannot list questions', function () {
    $this->getJson('/api/questions')->assertUnauthorized();
});

// ----------------------------------------------------------------------------
// Show (single question)
// ----------------------------------------------------------------------------
it('any authenticated user can view a question', function () {
    $user = User::factory()->create(['role' => UserRole::User]);
    $question = Question::factory()->create();

    $this->actingAs($user)
        ->getJson("/api/questions/{$question->id}")
        ->assertOk()
        ->assertJsonFragment(['id' => $question->id]);
});

it('detail endpoint returns success', function () {
    $user = User::factory()->create();
    $question = Question::factory()->create();

    $this->actingAs($user)
        ->getJson("/api/questions/{$question->id}")
        ->assertOk();
});

// ----------------------------------------------------------------------------
// Store (create question – admin only)
// ----------------------------------------------------------------------------
it('admin can create a question', function () {
    $payload = [
        'title'         => 'Two Sum',
        'question_type' => 'cp',
        'statement'     => 'Given an array of integers...',
        'difficulty'    => 'easy',
        'languages' => [
            ['language_id' => $this->language->id],
        ],
    ];

    $this->actingAs($this->admin)
        ->postJson('/api/admin/questions', $payload)
        ->assertCreated()
        ->assertJsonFragment(['title' => 'Two Sum']);

    $this->assertDatabaseHas('questions', ['title' => 'Two Sum']);
});

it('non-admin cannot create a question', function () {
    $student = User::factory()->create(['role' => UserRole::User]);

    $this->actingAs($student)
        ->postJson('/api/admin/questions', [
            'title'         => 'Two Sum',
            'question_type' => 'cp',
            'statement'     => '...',
            'difficulty'    => 'easy',
            'languages' => [
                ['language_id' => $this->language->id],
            ],
        ])->assertForbidden();
});

it('validates required fields when creating a question', function () {
    $this->actingAs($this->admin)
        ->postJson('/api/admin/questions', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['title', 'question_type', 'statement', 'difficulty']);
});

// ----------------------------------------------------------------------------
// Update (edit question – admin only)
// ----------------------------------------------------------------------------
it('admin can update a question', function () {
    $question = Question::factory()->create();

    $this->actingAs($this->admin)
        ->putJson("/api/admin/questions/{$question->id}", ['title' => 'Updated'])
        ->assertOk();

    $this->assertDatabaseHas('questions', ['id' => $question->id, 'title' => 'Updated']);
});

it('non-admin cannot update a question', function () {
    $student = User::factory()->create(['role' => UserRole::User]);
    $question = Question::factory()->create();

    $this->actingAs($student)
        ->putJson("/api/admin/questions/{$question->id}", ['title' => 'hacker'])
        ->assertForbidden();
});

// ----------------------------------------------------------------------------
// Destroy (delete question – admin only)
// ----------------------------------------------------------------------------
it('admin can delete a question', function () {
    $question = Question::factory()->create();

    $this->actingAs($this->admin)
        ->deleteJson("/api/admin/questions/{$question->id}")
        ->assertOk();

    $this->assertDatabaseMissing('questions', ['id' => $question->id]);
});

it('non-admin cannot delete a question', function () {
    $student = User::factory()->create(['role' => UserRole::User]);
    $question = Question::factory()->create();

    $this->actingAs($student)
        ->deleteJson("/api/admin/questions/{$question->id}")
        ->assertForbidden();
});

// ----------------------------------------------------------------------------
// Solved (list solved questions for student)
// ----------------------------------------------------------------------------
it('student can list their solved questions', function () {
    $student = User::factory()->create(['role' => UserRole::User]);
    $question = Question::factory()->create();

    $student->solvedQuestions()->create(['question_id' => $question->id]);

    $this->actingAs($student)
        ->getJson('/api/questions/solved')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $question->id)
        ->assertJsonPath('data.0.is_solved', true)
        ->assertJsonMissingPath('data.0.statement')
        ->assertJsonMissingPath('data.0.schema_sql');
});

it('student can view solved list even if none solved', function () {
    $student = User::factory()->create(['role' => UserRole::User]);

    $this->actingAs($student)
        ->getJson('/api/questions/solved')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});
