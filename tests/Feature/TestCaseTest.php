<?php

use App\Models\Question;
use App\Models\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);
//php artisan test --filter=TestCaseTest

// ─── Admin can list sample and hidden test cases ──────────────────
test('admin can list every test case for one question', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $question = Question::factory()->create();
    $sample = TestCase::factory()->create([
        'question_id' => $question->id,
        'input' => 'sample input',
        'is_sample' => true,
    ]);
    $hidden = TestCase::factory()->create([
        'question_id' => $question->id,
        'input' => 'hidden input',
        'is_sample' => false,
    ]);
    $otherQuestionCase = TestCase::factory()->create();

    $response = $this->actingAs($admin)
        ->getJson("/api/admin/questions/{$question->id}/test-cases")
        ->assertOk()
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('data.0.id', $sample->id)
        ->assertJsonPath('data.0.is_sample', true)
        ->assertJsonPath('data.1.id', $hidden->id)
        ->assertJsonPath('data.1.is_sample', false)
        ->assertJsonMissing(['id' => $otherQuestionCase->id]);

    expect(collect($response->json('data'))->pluck('input')->all())
        ->toBe(['sample input', 'hidden input']);
});

test('test case listing uses validated deterministic pagination', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $question = Question::factory()->create();
    $testCases = TestCase::factory()->count(3)->create([
        'question_id' => $question->id,
    ]);

    $this->actingAs($admin)
        ->getJson("/api/admin/questions/{$question->id}/test-cases?per_page=2&page=2")
        ->assertOk()
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.current_page', 2)
        ->assertJsonPath('data.0.id', $testCases->last()->id);

    $this->actingAs($admin)
        ->getJson("/api/admin/questions/{$question->id}/test-cases?per_page=0")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('per_page');
});

test('student cannot list admin test cases', function () {
    $student = User::factory()->create(['role' => 'user']);
    $question = Question::factory()->create();

    $this->actingAs($student)
        ->getJson("/api/admin/questions/{$question->id}/test-cases")
        ->assertForbidden();
});

test('unauthenticated user cannot list admin test cases', function () {
    $question = Question::factory()->create();

    $this->getJson("/api/admin/questions/{$question->id}/test-cases")
        ->assertUnauthorized();
});

// ─── Admin can create a test case ─────────────────────────────────
test('admin can create a test case', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin);

    $question = Question::factory()->create();

    $response = $this->postJson("/api/admin/questions/{$question->id}/test-cases", [
        'input'            => '1 2',
        'expected_output'  => '3',
        'is_sample'        => false,
    ]);

    $response->assertStatus(201)
             ->assertJson([
                 'success' => true,
                 'message' => 'Test case created successfully',
             ]);

    $this->assertDatabaseHas('test_cases', [
        'question_id'      => $question->id,
        'input'            => '1 2',
        'expected_output'  => '3',
        'is_sample'        => 0,
    ]);
});

// ─── Student cannot create a test case ────────────────────────────
test('student cannot create a test case', function () {
    $student = User::factory()->create(['role' => 'user']);
    $this->actingAs($student);

    $question = Question::factory()->create();

    $response = $this->postJson("/api/admin/questions/{$question->id}/test-cases", [
        'input'            => '1 2',
        'expected_output'  => '3',
    ]);

    $response->assertStatus(403);
});

// ─── Admin can delete a test case ─────────────────────────────────
test('admin can delete a test case', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin);

    $testCase = TestCase::factory()->create();

    $response = $this->deleteJson("/api/admin/test-cases/{$testCase->id}");

    $response->assertStatus(200)
             ->assertJson([
                 'success' => true,
                 'message' => 'Test case deleted successfully',
             ]);

    $this->assertDatabaseMissing('test_cases', ['id' => $testCase->id]);
});

// ─── Student cannot delete a test case ────────────────────────────
test('student cannot delete a test case', function () {
    $student = User::factory()->create(['role' => 'user']);
    $this->actingAs($student);

    $testCase = TestCase::factory()->create();

    $response = $this->deleteJson("/api/admin/test-cases/{$testCase->id}");

    $response->assertStatus(403);
});

// ─── Validation errors ────────────────────────────────────────────
test('validation fails when is_sample is not boolean', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin);

    $question = Question::factory()->create();

    $response = $this->postJson("/api/admin/questions/{$question->id}/test-cases", [
        'input'    => 'foo',
        'is_sample' => 'not-a-boolean',
    ]);

    $response->assertStatus(422)
             ->assertJsonValidationErrors(['is_sample']);
});

// ─── Unauthenticated user cannot access any endpoint ──────────────
test('unauthenticated user cannot create or delete test cases', function () {
    $question = Question::factory()->create();
    $testCase = TestCase::factory()->create();

    $createResponse = $this->postJson("/api/admin/questions/{$question->id}/test-cases", []);
    $createResponse->assertStatus(401);

    $deleteResponse = $this->deleteJson("/api/admin/test-cases/{$testCase->id}");
    $deleteResponse->assertStatus(401);
});
