<?php

use App\Enums\UserRole;
use App\Models\Language;
use App\Models\Question;
use App\Models\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

dataset('sample-run capable roles', [
    'user' => [UserRole::User],
    'provider' => [UserRole::Provider],
    'admin' => [UserRole::Admin],
]);

dataset('unsupported sample-run question types', [
    'OOP' => ['oop'],
    'SQL' => ['sql'],
]);

beforeEach(function () {
    config([
        'services.piston.base_url' => 'http://piston:2000',
        'services.piston.compile_timeout_ms' => 10_000,
    ]);

    $this->question = Question::factory()->create([
        'time_limit_ms' => 2500,
        'memory_limit_mb' => 64,
    ]);
    $this->language = Language::factory()->create([
        'piston_language' => 'cpp',
        'version' => '10.2.0',
        'source_file_name' => 'main.cpp',
    ]);
    $this->question->questionLanguages()->create([
        'language_id' => $this->language->id,
    ]);
    $this->payload = [
        'language_id' => $this->language->id,
        'source_code' => 'int main() { return 0; }',
    ];
});

it('allows every stored role to run exposed CP samples synchronously', function (UserRole $role) {
    $actor = User::factory()->create(['role' => $role]);
    $sample = TestCase::factory()->create([
        'question_id' => $this->question->id,
        'input' => '2 2',
        'expected_output' => '4',
        'is_sample' => true,
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'http://piston:2000/api/v2/execute' => Http::response(['run' => [
            'stdout' => "4\n",
            'stderr' => '',
            'code' => 0,
            'signal' => null,
            'message' => null,
            'status' => null,
            'wall_time' => 18,
            'memory' => 2048 * 1024,
        ]]),
    ]);

    $response = $this->actingAs($actor)
        ->postJson("/api/questions/{$this->question->id}/run", $this->payload)
        ->assertOk()
        ->assertExactJson([
            'success' => true,
            'message' => 'Sample run completed.',
            'data' => [
                'question_id' => $this->question->id,
                'language_id' => $this->language->id,
                'status' => 'accepted',
                'passed_count' => 1,
                'total_count' => 1,
                'time_ms' => 18,
                'memory_kb' => 2048,
                'stderr' => null,
                'test_cases' => [[
                    'sample_test_case_id' => $sample->id,
                    'status' => 'accepted',
                    'input' => '2 2',
                    'expected_output' => '4',
                    'actual_output' => "4\n",
                    'time_ms' => 18,
                    'memory_kb' => 2048,
                    'stderr' => null,
                ]],
            ],
        ]);

    expect($response->json('data'))->not->toHaveKey('user_id');
    $this->assertDatabaseCount('submissions', 0);
    $this->assertDatabaseCount('user_solved_questions', 0);

    Http::assertSent(fn (Request $request) => $request['language'] === 'cpp'
        && $request['version'] === '10.2.0'
        && $request['files'][0]['name'] === 'main.cpp'
        && $request['files'][0]['content'] === $this->payload['source_code']
        && $request['stdin'] === '2 2'
        && $request['run_timeout'] === 2500
        && $request['compile_timeout'] === 10_000
        && $request['run_cpu_time'] === 2500
        && $request['compile_cpu_time'] === 10_000
        && $request['run_memory_limit'] === 64 * 1024 * 1024
    );
})->with('sample-run capable roles');

it('rejects guests with the established unauthenticated response', function () {
    TestCase::factory()->create([
        'question_id' => $this->question->id,
        'is_sample' => true,
    ]);

    $this->postJson("/api/questions/{$this->question->id}/run", $this->payload)
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Unauthenticated.');
});

it('returns accepted only after every exposed sample passes', function () {
    $actor = User::factory()->create();
    TestCase::factory()->create([
        'question_id' => $this->question->id,
        'input' => 'first',
        'expected_output' => 'one',
        'is_sample' => true,
    ]);
    TestCase::factory()->create([
        'question_id' => $this->question->id,
        'input' => 'second',
        'expected_output' => 'two',
        'is_sample' => true,
    ]);

    Http::fake([
        'http://piston:2000/api/v2/execute' => Http::sequence()
            ->push(['run' => [
                'stdout' => "one\n",
                'code' => 0,
                'status' => null,
                'signal' => null,
                'wall_time' => 5,
            ]])
            ->push(['run' => [
                'stdout' => "two\n",
                'code' => 0,
                'status' => null,
                'signal' => null,
                'wall_time' => 8,
            ]]),
    ]);

    $this->actingAs($actor)
        ->postJson("/api/questions/{$this->question->id}/run", $this->payload)
        ->assertOk()
        ->assertJsonPath('data.status', 'accepted')
        ->assertJsonPath('data.passed_count', 2)
        ->assertJsonPath('data.total_count', 2)
        ->assertJsonPath('data.time_ms', 8)
        ->assertJsonCount(2, 'data.test_cases');

    Http::assertSentCount(2);
    $this->assertDatabaseCount('submissions', 0);
    $this->assertDatabaseCount('user_solved_questions', 0);
});

it('requires a supported active language id', function () {
    $actor = User::factory()->create();
    $otherLanguage = Language::factory()->create();
    TestCase::factory()->create([
        'question_id' => $this->question->id,
        'is_sample' => true,
    ]);

    $this->actingAs($actor)
        ->postJson("/api/questions/{$this->question->id}/run", [
            'source_code' => 'code',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('language_id');

    $this->actingAs($actor)
        ->postJson("/api/questions/{$this->question->id}/run", [
            'language_id' => $otherLanguage->id,
            'source_code' => 'code',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('language_id');

    $this->language->update(['is_active' => false]);

    $this->actingAs($actor)
        ->postJson("/api/questions/{$this->question->id}/run", $this->payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('language_id');
});

it('requires source code and enforces the shared size limit', function () {
    $actor = User::factory()->create();
    TestCase::factory()->create([
        'question_id' => $this->question->id,
        'is_sample' => true,
    ]);

    $this->actingAs($actor)
        ->postJson("/api/questions/{$this->question->id}/run", [
            'language_id' => $this->language->id,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('source_code');

    $this->actingAs($actor)
        ->postJson("/api/questions/{$this->question->id}/run", [
            'language_id' => $this->language->id,
            'source_code' => str_repeat('x', 65_536),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('source_code');
});

it('rejects unsupported OOP and SQL sample runs', function (string $questionType) {
    $actor = User::factory()->create();
    $this->question->update(['question_type' => $questionType]);

    $this->actingAs($actor)
        ->postJson("/api/questions/{$this->question->id}/run", $this->payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('question');
})->with('unsupported sample-run question types');

it('returns a validation error when a CP question has no samples', function () {
    $actor = User::factory()->create();
    TestCase::factory()->create([
        'question_id' => $this->question->id,
        'is_sample' => false,
    ]);

    $this->actingAs($actor)
        ->postJson("/api/questions/{$this->question->id}/run", $this->payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('question');
});

it('executes and returns only exposed samples and never hidden cases', function () {
    $actor = User::factory()->create();
    $sample = TestCase::factory()->create([
        'question_id' => $this->question->id,
        'input' => 'public input',
        'expected_output' => 'public output',
        'is_sample' => true,
    ]);
    $hidden = TestCase::factory()->create([
        'question_id' => $this->question->id,
        'input' => 'secret input',
        'expected_output' => 'secret output',
        'is_sample' => false,
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'http://piston:2000/api/v2/execute' => Http::response(['run' => [
            'stdout' => 'public output',
            'code' => 0,
            'status' => null,
            'signal' => null,
        ]]),
    ]);

    $response = $this->actingAs($actor)
        ->postJson("/api/questions/{$this->question->id}/run", $this->payload)
        ->assertOk()
        ->assertJsonPath('data.total_count', 1)
        ->assertJsonPath('data.test_cases.0.sample_test_case_id', $sample->id);

    expect(collect($response->json('data.test_cases'))->pluck('sample_test_case_id'))
        ->not->toContain($hidden->id)
        ->and(json_encode($response->json()))
        ->not->toContain('secret input', 'secret output');

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => $request['stdin'] === 'public input');
});

it('returns wrong answer with exposed expected and actual output', function () {
    $actor = User::factory()->create();
    TestCase::factory()->create([
        'question_id' => $this->question->id,
        'input' => '2 2',
        'expected_output' => '4',
        'is_sample' => true,
    ]);

    Http::fake([
        'http://piston:2000/api/v2/execute' => Http::response(['run' => [
            'stdout' => '5',
            'stderr' => '',
            'code' => 0,
            'status' => null,
            'signal' => null,
        ]]),
    ]);

    $this->actingAs($actor)
        ->postJson("/api/questions/{$this->question->id}/run", $this->payload)
        ->assertOk()
        ->assertJsonPath('data.status', 'wrong_answer')
        ->assertJsonPath('data.passed_count', 0)
        ->assertJsonPath('data.test_cases.0.status', 'wrong_answer')
        ->assertJsonPath('data.test_cases.0.expected_output', '4')
        ->assertJsonPath('data.test_cases.0.actual_output', '5');
});

it('returns compile errors and stderr without fabricated case metrics', function () {
    $actor = User::factory()->create();
    TestCase::factory()->create([
        'question_id' => $this->question->id,
        'is_sample' => true,
    ]);

    Http::fake([
        'http://piston:2000/api/v2/execute' => Http::response(['compile' => [
            'stdout' => '',
            'stderr' => 'syntax error',
            'code' => 1,
            'status' => 'RE',
            'signal' => null,
        ]]),
    ]);

    $this->actingAs($actor)
        ->postJson("/api/questions/{$this->question->id}/run", $this->payload)
        ->assertOk()
        ->assertJsonPath('data.status', 'compile_error')
        ->assertJsonPath('data.passed_count', 0)
        ->assertJsonPath('data.time_ms', null)
        ->assertJsonPath('data.memory_kb', null)
        ->assertJsonPath('data.stderr', 'syntax error')
        ->assertJsonCount(0, 'data.test_cases');
});

it('maps runtime, time, and memory failures through the shared verdict rules', function (
    array $run,
    string $expectedStatus
) {
    $actor = User::factory()->create();
    TestCase::factory()->create([
        'question_id' => $this->question->id,
        'expected_output' => 'expected',
        'is_sample' => true,
    ]);

    Http::fake([
        'http://piston:2000/api/v2/execute' => Http::response(['run' => $run]),
    ]);

    $this->actingAs($actor)
        ->postJson("/api/questions/{$this->question->id}/run", $this->payload)
        ->assertOk()
        ->assertJsonPath('data.status', $expectedStatus)
        ->assertJsonPath('data.test_cases.0.status', $expectedStatus)
        ->assertJsonPath('data.stderr', $run['stderr'] ?: $run['message']);

    $this->assertDatabaseCount('submissions', 0);
    $this->assertDatabaseCount('user_solved_questions', 0);
})->with([
    'runtime error' => [[
        'stdout' => '',
        'stderr' => 'division by zero',
        'code' => 1,
        'status' => 'RE',
        'signal' => null,
        'message' => null,
    ], 'runtime_error'],
    'time limit' => [[
        'stdout' => '',
        'stderr' => '',
        'code' => null,
        'status' => 'TO',
        'signal' => 'SIGKILL',
        'message' => 'Time limit exceeded',
    ], 'tle'],
    'memory limit' => [[
        'stdout' => '',
        'stderr' => '',
        'code' => null,
        'status' => 'SG',
        'signal' => 'SIGKILL',
        'message' => 'Memory limit exceeded',
        'memory' => 64 * 1024 * 1024,
    ], 'mle'],
]);

it('rejects request fields that could target another account or bypass language selection', function (
    string $field,
    mixed $value
) {
    $actor = User::factory()->create();
    TestCase::factory()->create([
        'question_id' => $this->question->id,
        'is_sample' => true,
    ]);

    $this->actingAs($actor)
        ->postJson(
            "/api/questions/{$this->question->id}/run",
            array_merge($this->payload, [$field => $value])
        )
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'arbitrary user id' => ['user_id', 999],
    'Piston language' => ['piston_language', 'cpp'],
    'driver code' => ['driver_code', 'hidden harness'],
]);

it('returns a sanitized API error when the execution transport fails', function () {
    $actor = User::factory()->create();
    TestCase::factory()->create([
        'question_id' => $this->question->id,
        'is_sample' => true,
    ]);

    Http::fake([
        'http://piston:2000/api/v2/execute' => Http::response([
            'message' => 'private runner response',
        ], 500),
    ]);

    $response = $this->actingAs($actor)
        ->postJson("/api/questions/{$this->question->id}/run", $this->payload)
        ->assertStatus(503)
        ->assertExactJson([
            'success' => false,
            'message' => 'The sample execution service is unavailable.',
            'errors' => null,
        ]);

    expect(json_encode($response->json()))
        ->not->toContain('private runner response', 'RuntimeException', 'trace');
    $this->assertDatabaseCount('submissions', 0);
    $this->assertDatabaseCount('user_solved_questions', 0);
});
