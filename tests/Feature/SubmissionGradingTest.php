<?php

use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Jobs\GradingJob;
use App\Models\Language;
use App\Models\Question;
use App\Models\Submission;
use App\Models\TestCase;
use App\Models\User;
use App\Services\SubmissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

dataset('solving account roles', [
    'user' => [UserRole::User],
    'provider' => [UserRole::Provider],
    'admin' => [UserRole::Admin],
]);

beforeEach(function () {
    config([
        'services.piston.base_url' => 'http://piston:2000',
        'services.piston.compile_timeout_ms' => 10_000,
    ]);

    $this->student = User::factory()->create(['role' => UserRole::User]);
    $this->question = Question::factory()->create([
        'time_limit_ms' => 2500,
        'memory_limit_mb' => 64,
    ]);
    $this->language = Language::factory()->create([
        'piston_language' => 'python',
        'version' => '3.12.0',
        'source_file_name' => 'main.py',
    ]);
    $this->question->questionLanguages()->create([
        'language_id' => $this->language->id,
    ]);
    $this->submission = Submission::factory()->create([
        'user_id' => $this->student->id,
        'question_id' => $this->question->id,
        'language_id' => $this->language->id,
        'source_code' => 'print(input())',
    ]);
});

it('accepts a submission and records progress for every authenticated role', function (UserRole $role) {
    $this->student->update(['role' => $role]);
    TestCase::factory()->create([
        'question_id' => $this->question->id,
        'input' => 'first',
        'expected_output' => 'first',
    ]);
    TestCase::factory()->create([
        'question_id' => $this->question->id,
        'input' => 'second',
        'expected_output' => 'second',
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'http://piston:2000/api/v2/execute' => Http::sequence()
            ->push(['run' => [
                'stdout' => "first\n",
                'stderr' => '',
                'code' => 0,
                'signal' => null,
                'message' => null,
                'status' => null,
                'wall_time' => 10,
                'memory' => 2048,
            ]])
            ->push(['run' => [
                'stdout' => "second\n",
                'stderr' => '',
                'code' => 0,
                'signal' => null,
                'message' => null,
                'status' => null,
                'wall_time' => 15,
                'memory' => 4096,
            ]]),
    ]);

    $graded = app(SubmissionService::class)->grade($this->submission);

    expect($graded->status)->toBe(SubmissionStatus::Accepted)
        ->and($graded->time_ms)->toBe(15)
        ->and($graded->memory_kb)->toBe(4)
        ->and($graded->failed_test_case_id)->toBeNull();

    $this->assertDatabaseHas('user_solved_questions', [
        'user_id' => $this->student->id,
        'question_id' => $this->question->id,
        'submission_id' => $this->submission->id,
    ]);

    Http::assertSentCount(2);
    Http::assertSent(fn (Request $request) => $request->url() === 'http://piston:2000/api/v2/execute'
        && $request['language'] === 'python'
        && $request['version'] === '3.12.0'
        && $request['files'][0]['name'] === 'main.py'
        && $request['run_timeout'] === 2500
        && $request['compile_timeout'] === 10_000
        && $request['run_cpu_time'] === 2500
        && $request['compile_cpu_time'] === 10_000
        && $request['run_memory_limit'] === 64 * 1024 * 1024
    );
})->with('solving account roles');

it('keeps solved progress idempotent after repeated accepted submissions', function () {
    TestCase::factory()->create([
        'question_id' => $this->question->id,
        'input' => 'value',
        'expected_output' => 'value',
    ]);
    $laterSubmission = Submission::factory()->create([
        'user_id' => $this->student->id,
        'question_id' => $this->question->id,
        'language_id' => $this->language->id,
        'source_code' => 'print(input())',
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'http://piston:2000/api/v2/execute' => Http::sequence()
            ->push(['run' => [
                'stdout' => "value\n",
                'stderr' => '',
                'code' => 0,
                'signal' => null,
                'message' => null,
                'status' => null,
            ]])
            ->push(['run' => [
                'stdout' => "value\n",
                'stderr' => '',
                'code' => 0,
                'signal' => null,
                'message' => null,
                'status' => null,
            ]]),
    ]);

    app(SubmissionService::class)->grade($this->submission);
    app(SubmissionService::class)->grade($laterSubmission);

    $this->assertDatabaseCount('user_solved_questions', 1);
    $this->assertDatabaseHas('user_solved_questions', [
        'user_id' => $this->student->id,
        'question_id' => $this->question->id,
        'submission_id' => $this->submission->id,
    ]);
});

it('stops at the first wrong answer and records the failed test case', function () {
    $failedTestCase = TestCase::factory()->create([
        'question_id' => $this->question->id,
        'expected_output' => 'expected',
    ]);
    TestCase::factory()->create([
        'question_id' => $this->question->id,
        'expected_output' => 'never reached',
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'http://piston:2000/api/v2/execute' => Http::response(['run' => [
            'stdout' => 'actual',
            'stderr' => '',
            'code' => 0,
            'signal' => null,
            'message' => null,
            'status' => null,
            'wall_time' => 8,
            'memory' => 1024,
        ]]),
    ]);

    $graded = app(SubmissionService::class)->grade($this->submission);

    expect($graded->status)->toBe(SubmissionStatus::WrongAnswer)
        ->and($graded->failed_test_case_id)->toBe($failedTestCase->id);
    $this->assertDatabaseMissing('user_solved_questions', [
        'user_id' => $this->student->id,
        'question_id' => $this->question->id,
    ]);
    Http::assertSentCount(1);
});

it('maps Piston execution failures to submission verdicts', function (
    array $pistonResponse,
    SubmissionStatus $expectedStatus,
    string $expectedError
) {
    $testCase = TestCase::factory()->create([
        'question_id' => $this->question->id,
        'expected_output' => 'expected',
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'http://piston:2000/api/v2/execute' => Http::response($pistonResponse),
    ]);

    $graded = app(SubmissionService::class)->grade($this->submission);

    expect($graded->status)->toBe($expectedStatus)
        ->and($graded->failed_test_case_id)->toBe($testCase->id)
        ->and($graded->stderr)->toBe($expectedError);

    $this->assertDatabaseMissing('user_solved_questions', [
        'user_id' => $this->student->id,
        'question_id' => $this->question->id,
    ]);
})->with([
    'compile error' => [
        ['compile' => [
            'stdout' => '',
            'stderr' => 'syntax error',
            'code' => 1,
            'signal' => null,
            'message' => null,
            'status' => 'RE',
        ]],
        SubmissionStatus::CompileError,
        'syntax error',
    ],
    'runtime error' => [
        ['run' => [
            'stdout' => '',
            'stderr' => 'division by zero',
            'code' => 1,
            'signal' => null,
            'message' => null,
            'status' => 'RE',
        ]],
        SubmissionStatus::RuntimeError,
        'division by zero',
    ],
    'time limit exceeded' => [
        ['run' => [
            'stdout' => '',
            'stderr' => '',
            'code' => null,
            'signal' => 'SIGKILL',
            'message' => 'Time limit exceeded',
            'status' => 'TO',
        ]],
        SubmissionStatus::Tle,
        'Time limit exceeded',
    ],
    'memory limit exceeded' => [
        ['run' => [
            'stdout' => '',
            'stderr' => '',
            'code' => null,
            'signal' => 'SIGKILL',
            'message' => 'Memory limit exceeded',
            'status' => 'SG',
            'memory' => 64 * 1024 * 1024,
        ]],
        SubmissionStatus::Mle,
        'Memory limit exceeded',
    ],
]);

it('marks a submission when its queued grading job fails', function () {
    $job = new GradingJob($this->submission);

    $job->failed(new RuntimeException('Piston unavailable'));

    expect($this->submission->refresh()->status)->toBe(SubmissionStatus::RuntimeError)
        ->and($this->submission->stderr)
        ->toBe('The grading service could not process this submission.');

    $this->assertDatabaseMissing('user_solved_questions', [
        'user_id' => $this->student->id,
        'question_id' => $this->question->id,
    ]);
});
