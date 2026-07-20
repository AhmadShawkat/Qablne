<?php

use App\Models\TestCase;
use App\Models\User;
use App\Models\Question;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);
//php artisan test --filter=TestCaseTest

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
                 'message' => 'Created successfully',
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
    $student = User::factory()->create(['role' => 'student']);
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
                 'message' => 'Deleted successfully',
             ]);

    $this->assertDatabaseMissing('test_cases', ['id' => $testCase->id]);
});

// ─── Student cannot delete a test case ────────────────────────────
test('student cannot delete a test case', function () {
    $student = User::factory()->create(['role' => 'student']);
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
