<?php

use App\Enums\UserRole;
use App\Models\Question;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-09-04 12:00:00', 'UTC'));
    $this->student = User::factory()->create(['role' => UserRole::User]);
});

afterEach(function () {
    CarbonImmutable::setTestNow();
});

it('rejects an unauthenticated suggestions request', function () {
    $this->getJson('/api/questions/suggestions')->assertUnauthorized();
});

it('returns null daily and empty recommended when there are no cp questions', function () {
    $this->actingAs($this->student)
        ->getJson('/api/questions/suggestions')
        ->assertOk()
        ->assertJsonPath('data.daily', null)
        ->assertJsonPath('data.recommended', []);
});

it('picks a deterministic global daily cp question', function () {
    Question::factory()->count(6)->create();      // cp
    Question::factory()->oop()->create();          // must never be picked
    Question::factory()->sql()->create();

    $first = $this->actingAs($this->student)
        ->getJson('/api/questions/suggestions')
        ->assertOk()
        ->json('data.daily');

    $second = $this->actingAs($this->student)
        ->getJson('/api/questions/suggestions')
        ->assertOk()
        ->json('data.daily');

    expect($first['id'])->toBe($second['id'])          // stable within the day
        ->and($first['question_type'])->toBe('cp');    // only cp is solvable
});

it('reflects the callers solved state on the daily pick', function () {
    Question::factory()->count(6)->create();

    $dailyId = $this->actingAs($this->student)
        ->getJson('/api/questions/suggestions')
        ->json('data.daily.id');

    expect($this->actingAs($this->student)->getJson('/api/questions/suggestions')->json('data.daily.is_solved'))
        ->toBeFalse();

    $this->student->solvedQuestions()->create(['question_id' => $dailyId]);

    $after = $this->actingAs($this->student)
        ->getJson('/api/questions/suggestions')
        ->json('data.daily');

    expect($after['id'])->toBe($dailyId)
        ->and($after['is_solved'])->toBeTrue();
});

it('recommends only unsolved cp questions and never the daily pick', function () {
    Question::factory()->count(8)->create();
    Question::factory()->oop()->create();

    $response = $this->actingAs($this->student)
        ->getJson('/api/questions/suggestions')
        ->assertOk();

    $dailyId = $response->json('data.daily.id');
    $recommended = collect($response->json('data.recommended'));

    expect($recommended->count())->toBeLessThanOrEqual(5)
        ->and($recommended->count())->toBeGreaterThan(0);

    foreach ($recommended as $item) {
        expect($item['question_type'])->toBe('cp')
            ->and($item['is_solved'])->toBeFalse()
            ->and($item['id'])->not->toBe($dailyId);
    }
});

it('excludes already-solved questions from recommendations', function () {
    $solved = Question::factory()->create();
    Question::factory()->count(5)->create();
    $this->student->solvedQuestions()->create(['question_id' => $solved->id]);

    $ids = collect(
        $this->actingAs($this->student)
            ->getJson('/api/questions/suggestions')
            ->json('data.recommended')
    )->pluck('id')->all();

    expect($ids)->not->toContain($solved->id);
});

it('targets the difficulty the user has solved most', function () {
    // User solves three mediums.
    foreach (range(1, 3) as $i) {
        $q = Question::factory()->create(['difficulty' => 'medium']);
        $this->student->solvedQuestions()->create(['question_id' => $q->id]);
    }
    // Plenty of unsolved of each difficulty remain.
    $unsolvedMedium = Question::factory()->create(['difficulty' => 'medium']);
    Question::factory()->create(['difficulty' => 'easy']);
    Question::factory()->create(['difficulty' => 'hard']);

    $recommended = collect(
        $this->actingAs($this->student)
            ->getJson('/api/questions/suggestions')
            ->assertOk()
            ->json('data.recommended')
    );

    // The dominant difficulty (medium) is recommended first.
    expect($recommended->first()['difficulty'])->toBe('medium')
        ->and($recommended->pluck('id')->all())->toContain($unsolvedMedium->id);
});

it('cold-starts with unsolved cp questions when the user has solved nothing', function () {
    Question::factory()->create(['difficulty' => 'hard']);
    $easy = Question::factory()->create(['difficulty' => 'easy']);
    Question::factory()->create(['difficulty' => 'medium']);

    $recommended = collect(
        $this->actingAs($this->student)
            ->getJson('/api/questions/suggestions')
            ->assertOk()
            ->json('data.recommended')
    );

    expect($recommended->count())->toBeGreaterThan(0)
        // Easiest first on cold start.
        ->and($recommended->first()['difficulty'])->toBe('easy')
        ->and($recommended->pluck('id')->all())->toContain($easy->id);
});
