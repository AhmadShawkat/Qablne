<?php

use App\Enums\UserRole;
use App\Models\Language;
use App\Models\Question;
use App\Models\User;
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
    $question = Question::factory()->create([
        'input_format' => 'The first line contains two integers.',
        'output_format' => 'Print their sum.',
    ]);

    $this->actingAs($user)
        ->getJson("/api/questions/{$question->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $question->id)
        ->assertJsonPath('data.input_format', 'The first line contains two integers.')
        ->assertJsonPath('data.output_format', 'Print their sum.');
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
        'input_format'  => 'The first line contains the array length and target.',
        'output_format' => 'Print the matching indices.',
        'difficulty'    => 'easy',
        'languages' => [
            ['language_id' => $this->language->id],
        ],
    ];

    $this->actingAs($this->admin)
        ->postJson('/api/admin/questions', $payload)
        ->assertCreated()
        ->assertJsonFragment(['title' => 'Two Sum']);

    $this->assertDatabaseHas('questions', [
        'title' => 'Two Sum',
        'input_format' => 'The first line contains the array length and target.',
        'output_format' => 'Print the matching indices.',
    ]);
});

it('non-admin cannot create a question', function () {
    $student = User::factory()->create(['role' => UserRole::User]);

    $this->actingAs($student)
        ->postJson('/api/admin/questions', [
            'title'         => 'Two Sum',
            'question_type' => 'cp',
            'statement'     => '...',
            'input_format'  => 'Read the values.',
            'output_format' => 'Print the answer.',
            'difficulty'    => 'easy',
            'languages' => [
                ['language_id' => $this->language->id],
            ],
        ])->assertForbidden();
});

it('requires input and output formats when creating a CP question', function () {
    $this->actingAs($this->admin)
        ->postJson('/api/admin/questions', [
            'title' => 'Missing formats',
            'question_type' => 'cp',
            'statement' => 'Solve the problem.',
            'difficulty' => 'easy',
            'languages' => [
                ['language_id' => $this->language->id],
            ],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['input_format', 'output_format']);
});

it('prohibits CP input and output formats for SQL questions', function () {
    $this->actingAs($this->admin)
        ->postJson('/api/admin/questions', [
            'title' => 'SQL with CP formats',
            'question_type' => 'sql',
            'statement' => 'Query the users table.',
            'input_format' => 'Read users from stdin.',
            'output_format' => 'Print matching users.',
            'schema_sql' => 'CREATE TABLE users (id INTEGER PRIMARY KEY);',
            'difficulty' => 'easy',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['input_format', 'output_format']);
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
