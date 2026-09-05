<?php

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Question;
use App\Models\Tag;
use App\Models\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->student = User::factory()->create([
        'role' => UserRole::User,
    ]);
});

it('orders the newest questions first with id as the stable tie breaker', function () {
    $oldest = Question::factory()->create([
        'created_at' => '2026-07-26 12:00:00',
    ]);
    $firstNewest = Question::factory()->create([
        'created_at' => '2026-07-27 12:00:00',
    ]);
    $secondNewest = Question::factory()->create([
        'created_at' => '2026-07-27 12:00:00',
    ]);

    $response = $this->actingAs($this->student)
        ->getJson('/api/questions')
        ->assertOk();

    expect(collect($response->json('data'))->pluck('id')->all())->toBe([
        $secondNewest->id,
        $firstNewest->id,
        $oldest->id,
    ]);
});

it('searches trimmed text in question titles', function () {
    $match = Question::factory()->create([
        'title' => 'Array Rotation',
        'statement' => 'Rotate the given values.',
    ]);
    Question::factory()->create([
        'title' => 'Binary Tree',
        'statement' => 'Traverse the nodes.',
    ]);

    $response = $this->actingAs($this->student)
        ->getJson('/api/questions?search=%20array%20')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    expect($response->json('data.0.id'))->toBe($match->id);
});

it('searches question statements', function () {
    $match = Question::factory()->create([
        'title' => 'Sequence Check',
        'statement' => 'Find the longest palindrome in the sequence.',
    ]);
    Question::factory()->create([
        'title' => 'Graph Paths',
        'statement' => 'Count all reachable vertices.',
    ]);

    $response = $this->actingAs($this->student)
        ->getJson('/api/questions?search=palindrome')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    expect($response->json('data.0.id'))->toBe($match->id);
});

it('filters questions by difficulty', function () {
    $match = Question::factory()->create(['difficulty' => 'easy']);
    Question::factory()->create(['difficulty' => 'hard']);

    $response = $this->actingAs($this->student)
        ->getJson('/api/questions?difficulty=easy')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    expect($response->json('data.0.id'))->toBe($match->id);
});

it('filters questions by type', function () {
    $match = Question::factory()->sql()->create();
    Question::factory()->create(['question_type' => 'cp']);

    $response = $this->actingAs($this->student)
        ->getJson('/api/questions?type=sql')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    expect($response->json('data.0.id'))->toBe($match->id);
});

it('filters questions by tag id', function () {
    $tag = Tag::factory()->create();
    $otherTag = Tag::factory()->create();
    $match = Question::factory()->create();
    $other = Question::factory()->create();
    $match->tags()->attach($tag);
    $other->tags()->attach($otherTag);

    $response = $this->actingAs($this->student)
        ->getJson("/api/questions?tag={$tag->id}")
        ->assertOk()
        ->assertJsonCount(1, 'data');

    expect($response->json('data.0.id'))->toBe($match->id);
});

it('filters questions by company id', function () {
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();
    $match = Question::factory()->create();
    $other = Question::factory()->create();
    $match->companies()->attach($company);
    $other->companies()->attach($otherCompany);

    $response = $this->actingAs($this->student)
        ->getJson("/api/questions?company={$company->id}")
        ->assertOk()
        ->assertJsonCount(1, 'data');

    expect($response->json('data.0.id'))->toBe($match->id);
});

it('combines all supplied filters with and semantics', function () {
    $tag = Tag::factory()->create();
    $otherTag = Tag::factory()->create();
    $company = Company::factory()->create();
    $otherCompany = Company::factory()->create();

    $match = Question::factory()->create([
        'title' => 'Array Window',
        'statement' => 'Find a window.',
        'difficulty' => 'easy',
        'question_type' => 'cp',
    ]);
    $match->tags()->attach($tag);
    $match->companies()->attach($company);

    $wrongCompany = Question::factory()->create([
        'title' => 'Array Prefix',
        'difficulty' => 'easy',
        'question_type' => 'cp',
    ]);
    $wrongCompany->tags()->attach($tag);
    $wrongCompany->companies()->attach($otherCompany);

    $wrongTag = Question::factory()->create([
        'title' => 'Array Suffix',
        'difficulty' => 'easy',
        'question_type' => 'cp',
    ]);
    $wrongTag->tags()->attach($otherTag);
    $wrongTag->companies()->attach($company);

    $wrongDifficulty = Question::factory()->create([
        'title' => 'Array Queue',
        'difficulty' => 'hard',
        'question_type' => 'cp',
    ]);
    $wrongDifficulty->tags()->attach($tag);
    $wrongDifficulty->companies()->attach($company);

    $wrongType = Question::factory()->sql()->create([
        'title' => 'Array Rows',
        'difficulty' => 'easy',
    ]);
    $wrongType->tags()->attach($tag);
    $wrongType->companies()->attach($company);

    $query = http_build_query([
        'search' => 'array',
        'difficulty' => 'easy',
        'type' => 'cp',
        'tag' => $tag->id,
        'company' => $company->id,
        'page' => 1,
        'per_page' => 15,
    ]);

    $response = $this->actingAs($this->student)
        ->getJson("/api/questions?{$query}")
        ->assertOk()
        ->assertJsonCount(1, 'data');

    expect($response->json('data.0.id'))->toBe($match->id);
});

it('returns the shared pagination metadata', function () {
    Question::factory()->count(17)->create();

    $this->actingAs($this->student)
        ->getJson('/api/questions?page=2&per_page=5')
        ->assertOk()
        ->assertJsonCount(5, 'data')
        ->assertJsonPath('meta.current_page', 2)
        ->assertJsonPath('meta.per_page', 5)
        ->assertJsonPath('meta.total', 17)
        ->assertJsonPath('meta.last_page', 4)
        ->assertJsonPath('meta.from', 6)
        ->assertJsonPath('meta.to', 10);
});

it('rejects an invalid difficulty', function () {
    $this->actingAs($this->student)
        ->getJson('/api/questions?difficulty=legendary')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('difficulty');
});

it('rejects an invalid question type', function () {
    $this->actingAs($this->student)
        ->getJson('/api/questions?type=functional')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('type');
});

it('rejects invalid and nonexistent tag ids', function () {
    foreach (['tag=0', 'tag=999999'] as $query) {
        $this->actingAs($this->student)
            ->getJson("/api/questions?{$query}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tag');
    }
});

it('rejects invalid and nonexistent company ids', function () {
    foreach (['company=0', 'company=999999'] as $query) {
        $this->actingAs($this->student)
            ->getJson("/api/questions?{$query}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('company');
    }
});

it('rejects invalid page and per page values', function () {
    foreach ([
        'page=0' => 'page',
        'page=abc' => 'page',
        'per_page=0' => 'per_page',
        'per_page=101' => 'per_page',
        'per_page=abc' => 'per_page',
    ] as $query => $field) {
        $this->actingAs($this->student)
            ->getJson("/api/questions?{$query}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);
    }
});

it('rejects arrays for every scalar query parameter', function () {
    foreach ([
        'search' => 'term',
        'difficulty' => 'easy',
        'type' => 'cp',
        'tag' => 1,
        'company' => 1,
        'page' => 1,
        'per_page' => 15,
    ] as $field => $value) {
        $query = http_build_query([$field => [$value]]);

        $this->actingAs($this->student)
            ->getJson("/api/questions?{$query}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);
    }
});

it('uses localized validation messages', function () {
    $this->actingAs($this->student)
        ->getJson(
            '/api/questions?difficulty=invalid',
            ['Accept-Language' => 'ar-EG']
        )
        ->assertUnprocessable()
        ->assertJsonPath(
            'errors.difficulty.0',
            'الصعوبة المحددة لـ سؤال غير صالحة'
        );
});

it('returns safe question card summaries with tags and companies', function () {
    $tag = Tag::factory()->create(['name' => 'arrays']);
    $company = Company::factory()->create([
        'name' => 'Qablne',
        'logo_path' => 'logos/qablne.png',
    ]);
    $question = Question::factory()->oop()->create([
        'title' => 'Safe Summary',
        'statement' => 'Sensitive full statement',
        'schema_sql' => 'sensitive schema',
        'time_limit_ms' => null,
        'memory_limit_mb' => null,
    ]);
    $question->tags()->attach($tag);
    $question->companies()->attach($company);
    TestCase::factory()->create([
        'question_id' => $question->id,
        'is_sample' => true,
    ]);

    $response = $this->actingAs($this->student)
        ->getJson('/api/questions')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath(
            'message',
            'Question list retrieved successfully'
        )
        ->assertJsonStructure([
            'data' => [[
                'id',
                'title',
                'question_type',
                'difficulty',
                'time_limit_ms',
                'memory_limit_mb',
                'tags' => [['id', 'name']],
                'companies' => [['id', 'name', 'logo_path']],
                'is_solved',
            ]],
            'meta' => [
                'current_page',
                'per_page',
                'total',
                'last_page',
                'from',
                'to',
            ],
        ]);

    $item = $response->json('data.0');

    expect(array_keys($item))->toBe([
        'id',
        'title',
        'question_type',
        'difficulty',
        'time_limit_ms',
        'memory_limit_mb',
        'tags',
        'companies',
        'is_solved',
    ]);
    expect(array_keys($item['tags'][0]))->toBe(['id', 'name']);
    expect(array_keys($item['companies'][0]))->toBe([
        'id',
        'name',
        'logo_path',
    ]);
    expect($item['time_limit_ms'])->toBeNull();
    expect($item['memory_limit_mb'])->toBeNull();
    expect($item['is_solved'])->toBeFalse();
});

it('filters to only unsolved questions with solved=false and keeps pagination accurate', function () {
    $solved = Question::factory()->create();
    $unsolvedA = Question::factory()->create();
    $unsolvedB = Question::factory()->create();
    $this->student->solvedQuestions()->create(['question_id' => $solved->id]);

    $response = $this->actingAs($this->student)
        ->getJson('/api/questions?solved=false')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 2);

    $ids = collect($response->json('data'))->pluck('id')->all();
    expect($ids)->toContain($unsolvedA->id)
        ->and($ids)->toContain($unsolvedB->id)
        ->and($ids)->not->toContain($solved->id);

    foreach ($response->json('data') as $item) {
        expect($item['is_solved'])->toBeFalse();
    }
});

it('filters to only solved questions with solved=true', function () {
    $solved = Question::factory()->create();
    Question::factory()->create(); // unsolved
    $this->student->solvedQuestions()->create(['question_id' => $solved->id]);

    $response = $this->actingAs($this->student)
        ->getJson('/api/questions?solved=true')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('meta.total', 1);

    expect($response->json('data.0.id'))->toBe($solved->id)
        ->and($response->json('data.0.is_solved'))->toBeTrue();
});

it('scopes the solved filter to the authenticated user only', function () {
    $mine = Question::factory()->create();
    $theirs = Question::factory()->create();
    $otherStudent = User::factory()->create(['role' => UserRole::User]);
    $this->student->solvedQuestions()->create(['question_id' => $mine->id]);
    $otherStudent->solvedQuestions()->create(['question_id' => $theirs->id]);

    // For me, only $theirs is unsolved.
    $response = $this->actingAs($this->student)
        ->getJson('/api/questions?solved=false')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    expect($response->json('data.0.id'))->toBe($theirs->id);
});

it('rejects a non-boolean solved value', function () {
    $this->actingAs($this->student)
        ->getJson('/api/questions?solved=maybe')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('solved');
});

it('computes solved state only from the authenticated users solved rows', function () {
    $solved = Question::factory()->create();
    $solvedByAnotherUser = Question::factory()->create();
    $unsolved = Question::factory()->create();
    $otherStudent = User::factory()->create([
        'role' => UserRole::User,
    ]);

    $this->student->solvedQuestions()->create([
        'question_id' => $solved->id,
    ]);
    $otherStudent->solvedQuestions()->create([
        'question_id' => $solvedByAnotherUser->id,
    ]);

    $response = $this->actingAs($this->student)
        ->getJson('/api/questions')
        ->assertOk();

    $questions = collect($response->json('data'))->keyBy('id');

    expect($questions[$solved->id]['is_solved'])->toBeTrue()
        ->and($questions[$solvedByAnotherUser->id]['is_solved'])->toBeFalse()
        ->and($questions[$unsolved->id]['is_solved'])->toBeFalse();
});
