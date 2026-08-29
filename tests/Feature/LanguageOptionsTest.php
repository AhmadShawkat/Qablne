<?php

use App\Enums\UserRole;
use App\Models\Language;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => UserRole::Admin]);
    $this->student = User::factory()->create(['role' => UserRole::User]);
});

it('returns one dropdown option for the latest active version of each language', function () {
    Language::factory()->create([
        'piston_language' => 'python',
        'display_name' => 'Python',
        'version' => '3.9.0',
    ]);
    Language::factory()->create([
        'piston_language' => 'python',
        'display_name' => 'Python',
        'version' => '3.10.0',
    ]);
    Language::factory()->create([
        'piston_language' => 'python',
        'display_name' => 'Python',
        'version' => '3.11.0',
        'is_active' => false,
    ]);
    Language::factory()->create([
        'piston_language' => 'java',
        'display_name' => 'Java',
        'version' => '21',
    ]);

    $response = $this->actingAs($this->student)
        ->getJson('/api/languages')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonCount(2, 'data');

    expect($response->json('data'))->toBe([
        ['value' => 'java', 'label' => 'Java'],
        ['value' => 'python', 'label' => 'Python'],
    ]);
});

it('requires authentication to list language options', function () {
    $this->getJson('/api/languages')->assertUnauthorized();
});

it('creates a question from selected language values using latest active versions', function () {
    $oldPython = Language::factory()->create([
        'piston_language' => 'python',
        'display_name' => 'Python',
        'version' => '3.9.0',
        'applicable_to' => 'both',
    ]);
    $latestPython = Language::factory()->create([
        'piston_language' => 'python',
        'display_name' => 'Python',
        'version' => '3.12.0',
        'applicable_to' => 'both',
    ]);

    $response = $this->actingAs($this->admin)
        ->postJson('/api/admin/questions', [
            'title' => 'Selected languages question',
            'question_type' => 'cp',
            'statement' => 'Solve it.',
            'input_format' => 'Read the input.',
            'output_format' => 'Print the answer.',
            'difficulty' => 'easy',
            'allowed_languages' => ['python'],
        ])
        ->assertCreated();

    $questionId = $response->json('data.id');

    $this->assertDatabaseHas('question_language', [
        'question_id' => $questionId,
        'language_id' => $latestPython->id,
    ]);
    $this->assertDatabaseMissing('question_language', [
        'question_id' => $questionId,
        'language_id' => $oldPython->id,
    ]);
});

it('updates selected languages and exposes their values for form preselection', function () {
    $python = Language::factory()->create([
        'piston_language' => 'python',
        'display_name' => 'Python',
        'version' => '3.12.0',
        'applicable_to' => 'both',
    ]);
    $java = Language::factory()->create([
        'piston_language' => 'java',
        'display_name' => 'Java',
        'version' => '21',
        'applicable_to' => 'both',
    ]);
    $question = Question::factory()->create();
    $question->questionLanguages()->create(['language_id' => $python->id]);

    $this->actingAs($this->admin)
        ->putJson("/api/admin/questions/{$question->id}", [
            'allowed_languages' => ['java'],
        ])
        ->assertOk();

    $this->assertDatabaseMissing('question_language', [
        'question_id' => $question->id,
        'language_id' => $python->id,
    ]);
    $this->assertDatabaseHas('question_language', [
        'question_id' => $question->id,
        'language_id' => $java->id,
    ]);

    $this->actingAs($this->student)
        ->getJson("/api/questions/{$question->id}")
        ->assertOk()
        ->assertJsonPath('data.allowed_languages', ['java']);
});

it('rejects unknown inactive duplicate and inapplicable selected languages', function () {
    Language::factory()->create([
        'piston_language' => 'inactive',
        'display_name' => 'Inactive',
        'version' => '1.0.0',
        'is_active' => false,
    ]);
    Language::factory()->create([
        'piston_language' => 'oop-only',
        'display_name' => 'OOP only',
        'version' => '1.0.0',
        'applicable_to' => 'oop',
    ]);
    Language::factory()->create([
        'piston_language' => 'python',
        'display_name' => 'Python',
        'version' => '3.12.0',
        'applicable_to' => 'both',
    ]);

    foreach ([
        [['missing'], 'allowed_languages.0'],
        [['inactive'], 'allowed_languages.0'],
        [['python', 'python'], 'allowed_languages.1'],
        [['oop-only'], 'allowed_languages'],
    ] as [$allowedLanguages, $errorKey]) {
        $this->actingAs($this->admin)
            ->postJson('/api/admin/questions', [
                'title' => 'Invalid '.implode('-', $allowedLanguages),
                'question_type' => 'cp',
                'statement' => 'Solve it.',
                'difficulty' => 'easy',
                'allowed_languages' => $allowedLanguages,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors($errorKey);
    }
});

it('keeps per-language OOP driver code with the selected-list contract', function () {
    $java = Language::factory()->create([
        'piston_language' => 'java',
        'display_name' => 'Java',
        'version' => '21',
        'applicable_to' => 'both',
    ]);

    $response = $this->actingAs($this->admin)
        ->postJson('/api/admin/questions', [
            'title' => 'OOP selected languages question',
            'question_type' => 'oop',
            'statement' => 'Implement it.',
            'difficulty' => 'medium',
            'allowed_languages' => ['java'],
            'language_driver_codes' => [
                'java' => 'class Driver {}',
            ],
        ])
        ->assertCreated();

    $this->assertDatabaseHas('question_language', [
        'question_id' => $response->json('data.id'),
        'language_id' => $java->id,
        'driver_code' => 'class Driver {}',
    ]);
});
