<?php

use App\Enums\SubmissionStatus;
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

function grade(Submission $submission): Submission
{
    return app(SubmissionService::class)->grade($submission);
}

function sqlSubmission(Question $question, string $query, ?User $user = null): Submission
{
    return Submission::factory()->create([
        'user_id' => ($user ?? User::factory()->create())->id,
        'question_id' => $question->id,
        'language_id' => null,
        'source_code' => $query,
        'status' => SubmissionStatus::Pending,
    ]);
}

// ─── SQL (in-app SQLite, no Piston) ──────────────────────────────────

it('grades a correct SQL query as accepted and records solved progress', function () {
    $question = Question::factory()->sql()->create([
        'schema_sql' => "CREATE TABLE users (id INT, name TEXT); INSERT INTO users VALUES (1,'Ada'),(2,'Lin');",
    ]);
    TestCase::factory()->create([
        'question_id' => $question->id,
        'expected_result' => [['id' => 1, 'name' => 'Ada'], ['id' => 2, 'name' => 'Lin']],
        'is_sample' => false,
    ]);
    $user = User::factory()->create();

    $graded = grade(sqlSubmission($question, 'SELECT id, name FROM users;', $user));

    expect($graded->status)->toBe(SubmissionStatus::Accepted);
    $this->assertDatabaseHas('user_solved_questions', [
        'user_id' => $user->id,
        'question_id' => $question->id,
    ]);
});

it('accepts a differently ordered SQL result when the question is unordered', function () {
    $question = Question::factory()->sql()->create([
        'schema_sql' => "CREATE TABLE users (id INT, name TEXT); INSERT INTO users VALUES (1,'Ada'),(2,'Lin');",
        'is_ordered' => false,
    ]);
    TestCase::factory()->create([
        'question_id' => $question->id,
        'expected_result' => [['id' => 1, 'name' => 'Ada'], ['id' => 2, 'name' => 'Lin']],
    ]);

    // Query returns the rows in the opposite order.
    $graded = grade(sqlSubmission($question, 'SELECT id, name FROM users ORDER BY id DESC;'));

    expect($graded->status)->toBe(SubmissionStatus::Accepted);
});

it('enforces row order when the SQL question is ordered', function () {
    $schema = "CREATE TABLE users (id INT, name TEXT); INSERT INTO users VALUES (1,'Ada'),(2,'Lin');";
    $expected = [['id' => 1, 'name' => 'Ada'], ['id' => 2, 'name' => 'Lin']];

    $ordered = Question::factory()->sql()->create(['schema_sql' => $schema, 'is_ordered' => true]);
    TestCase::factory()->create(['question_id' => $ordered->id, 'expected_result' => $expected]);

    // Wrong order fails.
    expect(grade(sqlSubmission($ordered, 'SELECT id, name FROM users ORDER BY id DESC;'))->status)
        ->toBe(SubmissionStatus::WrongAnswer);

    // Right order passes.
    $ordered2 = Question::factory()->sql()->create(['schema_sql' => $schema, 'is_ordered' => true]);
    TestCase::factory()->create(['question_id' => $ordered2->id, 'expected_result' => $expected]);
    expect(grade(sqlSubmission($ordered2, 'SELECT id, name FROM users ORDER BY id ASC;'))->status)
        ->toBe(SubmissionStatus::Accepted);
});

it('marks a SQL query returning the wrong rows as wrong answer', function () {
    $question = Question::factory()->sql()->create([
        'schema_sql' => "CREATE TABLE users (id INT, name TEXT); INSERT INTO users VALUES (1,'Ada'),(2,'Lin');",
    ]);
    TestCase::factory()->create([
        'question_id' => $question->id,
        'expected_result' => [['id' => 1, 'name' => 'Ada']],
    ]);

    expect(grade(sqlSubmission($question, 'SELECT id, name FROM users;'))->status)
        ->toBe(SubmissionStatus::WrongAnswer);
});

it('marks an invalid SQL query as a runtime error', function () {
    $question = Question::factory()->sql()->create([
        'schema_sql' => 'CREATE TABLE users (id INT);',
    ]);
    TestCase::factory()->create([
        'question_id' => $question->id,
        'expected_result' => [['id' => 1]],
    ]);

    $graded = grade(sqlSubmission($question, 'SELECT * FROM does_not_exist;'));

    expect($graded->status)->toBe(SubmissionStatus::RuntimeError)
        ->and($graded->stderr)->not->toBeNull();
});

it('runs SQL samples in-app and returns results without a language', function () {
    $question = Question::factory()->sql()->create([
        'schema_sql' => 'CREATE TABLE t (x INT); INSERT INTO t VALUES (5);',
    ]);
    TestCase::factory()->create([
        'question_id' => $question->id,
        'expected_result' => [['x' => 5]],
        'is_sample' => true,
    ]);
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson("/api/questions/{$question->id}/run", ['source_code' => 'SELECT x FROM t;'])
        ->assertOk()
        ->assertJsonPath('data.status', 'accepted')
        ->assertJsonPath('data.language_id', null);
});

// ─── OOP (Piston, driver + student files) ────────────────────────────

function oopQuestionWithDriver(): array
{
    config([
        'services.piston.base_url' => 'http://piston:2000',
        'services.piston.compile_timeout_ms' => 10_000,
    ]);

    $question = Question::factory()->oop()->create(['time_limit_ms' => 2000, 'memory_limit_mb' => 64]);
    $language = Language::factory()->create([
        'piston_language' => 'python',
        'version' => '3.12.0',
        'source_file_name' => 'main.py',
    ]);
    $question->questionLanguages()->create([
        'language_id' => $language->id,
        'driver_code' => 'from main import Solution'."\n".'print(Solution().run())',
    ]);

    return [$question, $language];
}

it('grades an OOP submission through Piston, sending the driver and student files', function () {
    [$question, $language] = oopQuestionWithDriver();
    TestCase::factory()->create([
        'question_id' => $question->id,
        'expected_output' => '42',
        'is_sample' => false,
    ]);
    $user = User::factory()->create();
    $submission = Submission::factory()->create([
        'user_id' => $user->id,
        'question_id' => $question->id,
        'language_id' => $language->id,
        'source_code' => 'class Solution:'."\n".'    def run(self): return 42',
        'status' => SubmissionStatus::Pending,
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'http://piston:2000/api/v2/execute' => Http::response(['run' => [
            'stdout' => "42\n", 'stderr' => '', 'code' => 0, 'signal' => null,
            'message' => null, 'status' => null, 'wall_time' => 6, 'memory' => 2048,
        ]]),
    ]);

    $graded = grade($submission);

    expect($graded->status)->toBe(SubmissionStatus::Accepted);
    $this->assertDatabaseHas('user_solved_questions', [
        'user_id' => $user->id,
        'question_id' => $question->id,
    ]);

    Http::assertSent(function (Request $request) {
        $files = $request['files'];

        return count($files) === 2
            && $files[0]['name'] === 'driver.py'
            && str_contains($files[0]['content'], 'import Solution')
            && $files[1]['name'] === 'main.py'
            && str_contains($files[1]['content'], 'class Solution');
    });
});

it('marks an OOP submission with mismatched output as wrong answer', function () {
    [$question, $language] = oopQuestionWithDriver();
    TestCase::factory()->create([
        'question_id' => $question->id,
        'expected_output' => '42',
    ]);
    $submission = Submission::factory()->create([
        'question_id' => $question->id,
        'language_id' => $language->id,
        'source_code' => 'class Solution: ...',
        'status' => SubmissionStatus::Pending,
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'http://piston:2000/api/v2/execute' => Http::response(['run' => [
            'stdout' => "43\n", 'stderr' => '', 'code' => 0, 'signal' => null,
            'message' => null, 'status' => null, 'wall_time' => 6, 'memory' => 2048,
        ]]),
    ]);

    expect(grade($submission)->status)->toBe(SubmissionStatus::WrongAnswer);
});

it('runs OOP samples through Piston with the driver file', function () {
    [$question, $language] = oopQuestionWithDriver();
    TestCase::factory()->create([
        'question_id' => $question->id,
        'expected_output' => '42',
        'is_sample' => true,
    ]);
    $user = User::factory()->create();

    Http::preventStrayRequests();
    Http::fake([
        'http://piston:2000/api/v2/execute' => Http::response(['run' => [
            'stdout' => "42\n", 'stderr' => '', 'code' => 0, 'signal' => null,
            'message' => null, 'status' => null, 'wall_time' => 6, 'memory' => 2048,
        ]]),
    ]);

    $this->actingAs($user)
        ->postJson("/api/questions/{$question->id}/run", [
            'language_id' => $language->id,
            'source_code' => 'class Solution: ...',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'accepted');

    Http::assertSent(fn (Request $request) => count($request['files']) === 2
        && $request['files'][0]['name'] === 'driver.py');
});

// ─── OOP on single-file runtimes (Java): driver + student merged ─────

it('merges the OOP driver and student into one file for single-file (java) runtimes', function () {
    config([
        'services.piston.base_url' => 'http://piston:2000',
        'services.piston.compile_timeout_ms' => 10_000,
        'services.piston.single_file_languages' => ['java'],
    ]);

    $question = Question::factory()->oop()->create(['time_limit_ms' => 2000, 'memory_limit_mb' => 64]);
    $language = Language::factory()->create([
        'piston_language' => 'java',
        'version' => '15.0.2',
        'source_file_name' => 'Main.java',
    ]);
    $question->questionLanguages()->create([
        'language_id' => $language->id,
        'driver_code' => "import java.util.*;\npublic class driver {\n    public static void main(String[] a){ System.out.println(new Main().go()); }\n}",
    ]);
    TestCase::factory()->create(['question_id' => $question->id, 'expected_output' => '7', 'is_sample' => false]);
    $submission = Submission::factory()->create([
        'question_id' => $question->id,
        'language_id' => $language->id,
        'source_code' => "import java.util.*;\npublic class Main {\n    public int go(){ return 7; }\n}",
        'status' => SubmissionStatus::Pending,
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'http://piston:2000/api/v2/execute' => Http::response(['run' => [
            'stdout' => "7\n", 'stderr' => '', 'code' => 0, 'signal' => null,
            'message' => null, 'status' => null, 'wall_time' => 6, 'memory' => 2048,
        ]]),
    ]);

    expect(grade($submission)->status)->toBe(SubmissionStatus::Accepted);

    Http::assertSent(function (Request $request) {
        $files = $request['files'];
        $content = $files[0]['content'];

        return count($files) === 1
            && $files[0]['name'] === 'Main.java'
            && str_contains($content, 'class driver')
            && str_contains($content, 'class Main')
            // the shared import is de-duplicated to a single directive...
            && substr_count($content, 'import java.util.*;') === 1
            // ...hoisted above every class declaration...
            && strpos($content, 'import java.util.*;') < strpos($content, 'class driver')
            // ...and the driver (entry point) precedes the student class.
            && strpos($content, 'class driver') < strpos($content, 'class Main');
    });
});
