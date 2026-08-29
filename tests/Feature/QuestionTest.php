<?php

use App\Enums\UserRole;
use App\Models\Language;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);
// php artisan test --filter=QuestionTest

dataset('question library authenticated roles', [
    'user' => [UserRole::User],
    'provider' => [UserRole::Provider],
    'admin' => [UserRole::Admin],
]);

dataset('question management non-admin roles', [
    'user' => [UserRole::User],
    'provider' => [UserRole::Provider],
]);

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => UserRole::Admin]);
    $this->language = Language::factory()->create();
});

// ----------------------------------------------------------------------------
// Index (list questions)
// ----------------------------------------------------------------------------
it('every authenticated role can list questions', function (UserRole $role) {
    $user = User::factory()->create(['role' => $role]);
    Question::factory()->count(3)->create();

    $this->actingAs($user)
        ->getJson('/api/questions')
        ->assertOk()
        ->assertJsonCount(3, 'data');
})->with('question library authenticated roles');

it('unauthenticated user cannot list questions', function () {
    $this->getJson('/api/questions')->assertUnauthorized();
});

// ----------------------------------------------------------------------------
// Show (single question)
// ----------------------------------------------------------------------------
it('every authenticated role can view a question', function (UserRole $role) {
    $user = User::factory()->create(['role' => $role]);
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
})->with('question library authenticated roles');

it('unauthenticated user cannot view a question', function () {
    $question = Question::factory()->create();

    $this->getJson("/api/questions/{$question->id}")->assertUnauthorized();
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
        'title' => 'Two Sum',
        'question_type' => 'cp',
        'statement' => 'Given an array of integers...',
        'constraints' => '1 <= n <= 100000',
        'input_format' => 'The first line contains the array length and target.',
        'output_format' => 'Print the matching indices.',
        'difficulty' => 'easy',
        'languages' => [
            [
                'language_id' => $this->language->id,
                'starter_code' => "def solve():\n    pass",
            ],
        ],
    ];

    $this->actingAs($this->admin)
        ->postJson('/api/admin/questions', $payload)
        ->assertCreated()
        ->assertJsonFragment(['title' => 'Two Sum']);

    $this->assertDatabaseHas('questions', [
        'title' => 'Two Sum',
        'constraints' => '1 <= n <= 100000',
        'input_format' => 'The first line contains the array length and target.',
        'output_format' => 'Print the matching indices.',
    ]);
    $this->assertDatabaseHas('question_language', [
        'question_id' => Question::where('title', 'Two Sum')->value('id'),
        'language_id' => $this->language->id,
        'starter_code' => "def solve():\n    pass",
    ]);
});

it('non-admin cannot create a question', function (UserRole $role) {
    $account = User::factory()->create(['role' => $role]);

    $this->actingAs($account)
        ->postJson('/api/admin/questions', [
            'title' => 'Two Sum',
            'question_type' => 'cp',
            'statement' => '...',
            'input_format' => 'Read the values.',
            'output_format' => 'Print the answer.',
            'difficulty' => 'easy',
            'languages' => [
                ['language_id' => $this->language->id],
            ],
        ])->assertForbidden();
})->with('question management non-admin roles');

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
    $question->questionLanguages()->create([
        'language_id' => $this->language->id,
    ]);

    $this->actingAs($this->admin)
        ->putJson("/api/admin/questions/{$question->id}", [
            'title' => 'Updated',
            'constraints' => '1 <= n <= 200000',
            'languages' => [[
                'language_id' => $this->language->id,
                'starter_code' => "function solve() {\n}",
            ]],
        ])
        ->assertOk();

    $this->assertDatabaseHas('questions', [
        'id' => $question->id,
        'title' => 'Updated',
        'constraints' => '1 <= n <= 200000',
    ]);
    $this->assertDatabaseHas('question_language', [
        'question_id' => $question->id,
        'language_id' => $this->language->id,
        'starter_code' => "function solve() {\n}",
    ]);
});

it('non-admin cannot update a question', function (UserRole $role) {
    $account = User::factory()->create(['role' => $role]);
    $question = Question::factory()->create();

    $this->actingAs($account)
        ->putJson("/api/admin/questions/{$question->id}", ['title' => 'hacker'])
        ->assertForbidden();
})->with('question management non-admin roles');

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

it('non-admin cannot delete a question', function (UserRole $role) {
    $account = User::factory()->create(['role' => $role]);
    $question = Question::factory()->create();

    $this->actingAs($account)
        ->deleteJson("/api/admin/questions/{$question->id}")
        ->assertForbidden();
})->with('question management non-admin roles');

// ----------------------------------------------------------------------------
// Solved (list solved questions for the authenticated account)
// ----------------------------------------------------------------------------
it('every authenticated role can list only its own solved questions', function (UserRole $role) {
    $account = User::factory()->create(['role' => $role]);
    $otherAccount = User::factory()->create();
    $question = Question::factory()->create();
    $otherQuestion = Question::factory()->create();

    $account->solvedQuestions()->create(['question_id' => $question->id]);
    $otherAccount->solvedQuestions()->create(['question_id' => $otherQuestion->id]);

    $this->actingAs($account)
        ->getJson('/api/questions/solved')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $question->id)
        ->assertJsonPath('data.0.is_solved', true)
        ->assertJsonMissingPath('data.0.statement')
        ->assertJsonMissingPath('data.0.schema_sql')
        ->assertJsonMissing(['id' => $otherQuestion->id]);
})->with('question library authenticated roles');

it('student can view solved list even if none solved', function () {
    $student = User::factory()->create(['role' => UserRole::User]);

    $this->actingAs($student)
        ->getJson('/api/questions/solved')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

it('unauthenticated user cannot list solved questions', function () {
    $this->getJson('/api/questions/solved')->assertUnauthorized();
});
