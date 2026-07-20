<?php

use App\Enums\UserRole;
use App\Models\Question;
use App\Models\Submission;
use App\Models\User;
use App\Models\UserSolvedQuestion;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
//php artisan test --filter=UserSolvedQuestionTest
uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(AdminUserSeeder::class);
    $this->admin = User::where('email', 'admin@techhire.com')->first();
    $this->student = User::factory()->create(['role' => UserRole::Student->value]);
});

it('allows authenticated admin to list user solved questions', function () {
    UserSolvedQuestion::factory()->count(3)->create();

    $this->actingAs($this->admin)
        ->getJson('/api/user-solved-questions')
        ->assertOk()
        ->assertJsonStructure(['success', 'data']);
});

it('allows authenticated admin to view a user solved question', function () {
    $item = UserSolvedQuestion::factory()->create();

    $this->actingAs($this->admin)
        ->getJson("/api/user-solved-questions/{$item->id}")
        ->assertOk()
        ->assertJson(['success' => true]);
});

it('allows admin to create a user solved question', function () {
    $user       = User::factory()->create();
    $question   = Question::factory()->create();
    $submission = Submission::factory()->create();

    $payload = [
        'user_id'       => $user->id,
        'question_id'   => $question->id,
        'submission_id' => $submission->id,
    ];

    $this->actingAs($this->admin)
        ->postJson('/api/user-solved-questions', $payload)
        ->assertCreated()
        ->assertJson(['success' => true]);

    $this->assertDatabaseHas('user_solved_questions', $payload);
});

it('does not allow non-admin to create a user solved question', function () {
    $payload = [
        'user_id'     => $this->student->id,
        'question_id' => Question::factory()->create()->id,
    ];

    $this->actingAs($this->student)
        ->postJson('/api/user-solved-questions', $payload)
        ->assertForbidden();
});

it('allows admin to update a user solved question', function () {
    $item    = UserSolvedQuestion::factory()->create();
    $newUser = User::factory()->create();

    $this->actingAs($this->admin)
        ->putJson("/api/user-solved-questions/{$item->id}", ['user_id' => $newUser->id])
        ->assertOk()
        ->assertJson(['success' => true]);

    $this->assertDatabaseHas('user_solved_questions', [
        'id'      => $item->id,
        'user_id' => $newUser->id,
    ]);
});

it('does not allow non-admin to update a user solved question', function () {
    $item = UserSolvedQuestion::factory()->create();

    $this->actingAs($this->student)
        ->putJson("/api/user-solved-questions/{$item->id}", ['user_id' => $this->student->id])
        ->assertForbidden();
});

it('allows admin to delete a user solved question', function () {
    $item = UserSolvedQuestion::factory()->create();

    $this->actingAs($this->admin)
        ->deleteJson("/api/user-solved-questions/{$item->id}")
        ->assertOk()
        ->assertJson(['success' => true]);

    $this->assertDatabaseMissing('user_solved_questions', ['id' => $item->id]);
});

it('does not allow non-admin to delete a user solved question', function () {
    $item = UserSolvedQuestion::factory()->create();

    $this->actingAs($this->student)
        ->deleteJson("/api/user-solved-questions/{$item->id}")
        ->assertForbidden();
});

it('validates required fields on create', function () {
    $this->actingAs($this->admin)
        ->postJson('/api/user-solved-questions', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['user_id', 'question_id']);
});

it('enforces the unique constraint on create', function () {
    $user       = User::factory()->create();
    $question   = Question::factory()->create();
    $submission = Submission::factory()->create();

    $this->actingAs($this->admin)
        ->postJson('/api/user-solved-questions', [
            'user_id'       => $user->id,
            'question_id'   => $question->id,
            'submission_id' => $submission->id,
        ])->assertCreated();

    $this->actingAs($this->admin)
        ->postJson('/api/user-solved-questions', [
            'user_id'     => $user->id,
            'question_id' => $question->id,
        ])->assertStatus(422)
        ->assertJsonValidationErrors(['question_id']);
});
