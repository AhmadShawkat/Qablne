<?php

use App\Enums\UserRole;
use App\Models\Language;
use App\Models\Question;
use App\Models\QuestionLanguage;
use App\Models\Submission;
use App\Models\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => UserRole::Admin]);
    $this->student = User::factory()->create(['role' => UserRole::User]);
    $this->language = Language::factory()->create([
        'piston_language' => 'java',
        'display_name' => 'Java',
        'version' => '21',
        'source_file_name' => 'Main.java',
        'applicable_to' => 'both',
    ]);
});

it('returns safe question details with languages and without driver code', function () {
    $question = Question::factory()->oop()->create([
        'constraints' => '1 <= n <= 100000',
    ]);
    QuestionLanguage::create([
        'question_id' => $question->id,
        'language_id' => $this->language->id,
        'driver_code' => 'sensitive harness',
        'starter_code' => 'class Solution {}',
    ]);
    $sample = TestCase::factory()->create([
        'question_id' => $question->id,
        'is_sample' => true,
    ]);
    $hidden = TestCase::factory()->create([
        'question_id' => $question->id,
        'is_sample' => false,
    ]);

    $response = $this->actingAs($this->student)
        ->getJson("/api/questions/{$question->id}")
        ->assertOk()
        ->assertJsonPath('data.constraints', '1 <= n <= 100000')
        ->assertJsonPath('data.languages.0.source_file_name', 'Main.java')
        ->assertJsonPath('data.languages.0.starter_code', 'class Solution {}')
        ->assertJsonPath('data.sample_test_cases.0.id', $sample->id)
        ->assertJsonMissingPath('data.languages.0.driver_code')
        ->assertJsonMissing(['driver_code' => 'sensitive harness']);

    expect(collect($response->json('data.sample_test_cases'))->pluck('id'))
        ->not->toContain($hidden->id);
});

it('returns null constraints and starter code explicitly', function () {
    $question = Question::factory()->create(['constraints' => null]);
    QuestionLanguage::create([
        'question_id' => $question->id,
        'language_id' => $this->language->id,
        'starter_code' => null,
    ]);

    $this->actingAs($this->student)
        ->getJson("/api/questions/{$question->id}")
        ->assertOk()
        ->assertJsonPath('data.constraints', null)
        ->assertJsonPath('data.languages.0.starter_code', null);
});

it('requires language drivers when transitioning a CP question to OOP', function () {
    $question = Question::factory()->create();
    QuestionLanguage::create([
        'question_id' => $question->id,
        'language_id' => $this->language->id,
    ]);

    $this->actingAs($this->admin)
        ->putJson("/api/admin/questions/{$question->id}", [
            'question_type' => 'oop',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('languages');

    $this->actingAs($this->admin)
        ->putJson("/api/admin/questions/{$question->id}", [
            'question_type' => 'oop',
            'languages' => [[
                'language_id' => $this->language->id,
                'driver_code' => 'class Driver {}',
            ]],
        ])
        ->assertOk();

    expect($question->refresh()->question_type->value)->toBe('oop');
    $this->assertDatabaseHas('question_language', [
        'question_id' => $question->id,
        'language_id' => $this->language->id,
        'driver_code' => 'class Driver {}',
    ]);
});

it('clears driver code when transitioning an OOP question to CP', function () {
    $question = Question::factory()->oop()->create();
    QuestionLanguage::create([
        'question_id' => $question->id,
        'language_id' => $this->language->id,
        'driver_code' => 'class Driver {}',
    ]);

    $this->actingAs($this->admin)
        ->putJson("/api/admin/questions/{$question->id}", [
            'question_type' => 'cp',
            'input_format' => 'Read the input.',
            'output_format' => 'Print the answer.',
        ])
        ->assertOk();

    $this->assertDatabaseHas('question_language', [
        'question_id' => $question->id,
        'language_id' => $this->language->id,
        'driver_code' => null,
    ]);
});

it('removes CP-only fields and languages when transitioning to SQL and requires a schema', function () {
    $question = Question::factory()->create([
        'input_format' => 'Read the input.',
        'output_format' => 'Print the answer.',
    ]);
    QuestionLanguage::create([
        'question_id' => $question->id,
        'language_id' => $this->language->id,
    ]);

    $this->actingAs($this->admin)
        ->putJson("/api/admin/questions/{$question->id}", [
            'question_type' => 'sql',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('schema_sql');

    $this->actingAs($this->admin)
        ->putJson("/api/admin/questions/{$question->id}", [
            'question_type' => 'sql',
            'schema_sql' => 'CREATE TABLE items (id INTEGER);',
        ])
        ->assertOk();

    expect($question->refresh()->question_type->value)->toBe('sql')
        ->and($question->schema_sql)->toBe('CREATE TABLE items (id INTEGER);')
        ->and($question->input_format)->toBeNull()
        ->and($question->output_format)->toBeNull();
    $this->assertDatabaseMissing('question_language', [
        'question_id' => $question->id,
    ]);
});

it('requires languages and clears schema when transitioning SQL to CP', function () {
    $question = Question::factory()->sql()->create();

    $this->actingAs($this->admin)
        ->putJson("/api/admin/questions/{$question->id}", [
            'question_type' => 'cp',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('languages');

    $this->actingAs($this->admin)
        ->putJson("/api/admin/questions/{$question->id}", [
            'question_type' => 'cp',
            'input_format' => 'Read the input.',
            'output_format' => 'Print the answer.',
            'languages' => [[
                'language_id' => $this->language->id,
            ]],
        ])
        ->assertOk();

    expect($question->refresh()->question_type->value)->toBe('cp')
        ->and($question->schema_sql)->toBeNull()
        ->and($question->input_format)->toBe('Read the input.')
        ->and($question->output_format)->toBe('Print the answer.');
    $this->assertDatabaseHas('question_language', [
        'question_id' => $question->id,
        'language_id' => $this->language->id,
        'driver_code' => null,
    ]);
});

it('stores submissions only through language_id and exposes its language relation', function () {
    $submission = Submission::create([
        'user_id' => $this->student->id,
        'question_id' => Question::factory()->create()->id,
        'language_id' => $this->language->id,
        'source_code' => 'class Main {}',
    ]);

    expect(Schema::getColumnListing('submissions'))
        ->toContain('language_id')
        ->not->toContain('language')
        ->not->toContain('language_version');
    expect($submission->language->is($this->language))->toBeTrue();
});

it('removes and restores the submission language_id column during migration rollback', function () {
    $migration = require database_path('migrations/2026_08_07_125757_add_fk_to_submissions_table.php');

    $migration->down();
    expect(Schema::hasColumn('submissions', 'language_id'))->toBeFalse();

    $migration->up();
    expect(Schema::hasColumn('submissions', 'language_id'))->toBeTrue();
});

it('rolls back and restores question experience columns', function () {
    $starterCodeMigration = require database_path('migrations/2026_08_29_000002_add_starter_code_to_question_language_table.php');
    $constraintsMigration = require database_path('migrations/2026_08_29_000001_add_constraints_to_questions_table.php');

    $starterCodeMigration->down();
    $constraintsMigration->down();

    expect(Schema::hasColumn('question_language', 'starter_code'))->toBeFalse()
        ->and(Schema::hasColumn('questions', 'constraints'))->toBeFalse();

    $constraintsMigration->up();
    $starterCodeMigration->up();

    expect(Schema::hasColumn('questions', 'constraints'))->toBeTrue()
        ->and(Schema::hasColumn('question_language', 'starter_code'))->toBeTrue();
});
