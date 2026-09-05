<?php

use App\Models\Language;
use App\Models\Question;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

function submissionLanguageMigration(): object
{
    return require database_path(
        'migrations/2026_08_30_000000_make_submission_language_id_authoritative.php'
    );
}

function createLegacySubmissionsTable(): void
{
    Schema::disableForeignKeyConstraints();
    Schema::dropIfExists('user_solved_questions');
    Schema::dropIfExists('submissions');
    Schema::enableForeignKeyConstraints();

    Schema::create('submissions', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained()->cascadeOnDelete();
        $table->foreignId('question_id')->constrained()->cascadeOnDelete();
        $table->string('language', 30);
        // SQLite cannot drop a named foreign key in-place. The isolated MySQL
        // verification covers replacement of the legacy SET NULL constraint.
        $table->unsignedBigInteger('language_id')->nullable();
        $table->string('language_version', 20);
        $table->mediumText('source_code');
        $table->string('status')->default('pending');
        $table->timestamp('created_at')->useCurrent();
    });
}

it('inserts a fresh submission with language id and no legacy language value', function () {
    $user = User::factory()->create();
    $question = Question::factory()->create();
    $language = Language::factory()->create();

    DB::table('submissions')->insert([
        'user_id' => $user->id,
        'question_id' => $question->id,
        'language_id' => $language->id,
        'source_code' => 'print("ok")',
    ]);

    $columns = collect(Schema::getColumns('submissions'))->keyBy('name');

    // language_id is nullable so SQL submissions (which run in-app with no
    // language) can store null; cp/oop always populate it.
    expect($columns)->toHaveKey('language_id')
        ->and($columns['language_id']['nullable'])->toBeTrue()
        ->and($columns)->not->toHaveKeys(['language', 'language_version']);

    $this->assertDatabaseHas('submissions', [
        'user_id' => $user->id,
        'language_id' => $language->id,
    ]);
});

it('backfills exact legacy language records before removing obsolete columns', function () {
    createLegacySubmissionsTable();

    $user = User::factory()->create();
    $question = Question::factory()->create();
    $language = Language::factory()->create([
        'piston_language' => 'cpp',
        'version' => '10.2.0',
    ]);

    $submissionId = DB::table('submissions')->insertGetId([
        'user_id' => $user->id,
        'question_id' => $question->id,
        'language' => 'cpp',
        'language_id' => null,
        'language_version' => '10.2.0',
        'source_code' => 'int main() {}',
    ]);

    submissionLanguageMigration()->up();

    $columns = collect(Schema::getColumns('submissions'))->keyBy('name');

    expect($columns['language_id']['nullable'])->toBeFalse()
        ->and($columns)->not->toHaveKeys(['language', 'language_version']);

    $this->assertDatabaseHas('submissions', [
        'id' => $submissionId,
        'language_id' => $language->id,
        'source_code' => 'int main() {}',
    ]);
});

it('aborts a legacy migration without dropping data when no exact language exists', function () {
    createLegacySubmissionsTable();

    $user = User::factory()->create();
    $question = Question::factory()->create();
    $submissionId = DB::table('submissions')->insertGetId([
        'user_id' => $user->id,
        'question_id' => $question->id,
        'language' => 'unknown-runtime',
        'language_id' => null,
        'language_version' => '1.0.0',
        'source_code' => 'source remains intact',
    ]);

    expect(fn () => submissionLanguageMigration()->up())
        ->toThrow(RuntimeException::class, (string) $submissionId);

    expect(Schema::hasColumns('submissions', ['language', 'language_version']))
        ->toBeTrue();
    $this->assertDatabaseHas('submissions', [
        'id' => $submissionId,
        'language_id' => null,
        'source_code' => 'source remains intact',
    ]);
});
