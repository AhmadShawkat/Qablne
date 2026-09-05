<?php

use App\Enums\SubmissionStatus;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Question;
use App\Models\Submission;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-09-05 12:00:00', 'UTC'));
});

function recordDashboardDaySolve(User $user, Question $question, string $instant): void
{
    $user->solvedQuestions()->firstOrCreate(['question_id' => $question->id])
        ->forceFill(['solved_at' => Carbon::parse($instant, 'UTC')])->save();
}

function dashboardDayUrl(array $query = []): string
{
    return '/api/dashboard/solved-questions?'.http_build_query(
        array_merge(['date' => '2026-08-30', 'per_page' => 12], $query)
    );
}

function assertDashboardDayTotal(User $user, string $date, string $timezone, int $total): void
{
    $calendar = test()->actingAs($user)->getJson('/api/dashboard/progress?'.http_build_query([
        'tz' => $timezone,
    ]))->assertOk()->json('data.calendar');

    expect(collect($calendar)->firstWhere('date', $date)['count'] ?? 0)->toBe($total);

    test()->getJson(dashboardDayUrl(['date' => $date, 'tz' => $timezone]))
        ->assertOk()->assertJsonPath('meta.total', $total);
}

it('requires an authenticated session even before validating the date', function () {
    $this->getJson('/api/dashboard/solved-questions')->assertUnauthorized();
    $this->getJson(dashboardDayUrl())->assertUnauthorized();
});

it('returns only the signed-in account solves for every dashboard role', function (UserRole $role) {
    $user = User::factory()->create(['role' => $role]);
    $other = User::factory()->create();
    $mine = Question::factory()->create();
    $theirs = Question::factory()->create();
    recordDashboardDaySolve($user, $mine, '2026-08-30 10:00:00');
    recordDashboardDaySolve($other, $theirs, '2026-08-30 11:00:00');
    recordDashboardDaySolve($other, $mine, '2026-08-29 11:00:00');

    $this->actingAs($user, 'web')->getJson(dashboardDayUrl())
        ->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $mine->id)
        ->assertJsonPath('data.0.is_solved', true)
        ->assertJsonPath('meta.total', 1);

    assertDashboardDayTotal($user, '2026-08-30', 'UTC', 1);
})->with([UserRole::User, UserRole::Provider, UserRole::Admin]);

it('rejects client-supplied ownership selectors', function (string $field) {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($user)->getJson(dashboardDayUrl([$field => $other->id]))
        ->assertUnprocessable()->assertJsonValidationErrors($field);
})->with(['user_id', 'owner_id']);

it('rejects invalid dates timezone and pagination with field errors', function (array $query, string $field) {
    $this->actingAs(User::factory()->create())->getJson(dashboardDayUrl($query))
        ->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    'missing date' => [['date' => null], 'date'],
    'empty date' => [['date' => ''], 'date'],
    'non-padded date' => [['date' => '2026-8-3'], 'date'],
    'timestamp' => [['date' => '2026-08-30T00:00:00Z'], 'date'],
    'wrong separator' => [['date' => '2026/08/30'], 'date'],
    'impossible day' => [['date' => '2026-04-31'], 'date'],
    'non-leap February' => [['date' => '2026-02-29'], 'date'],
    'invalid month' => [['date' => '2026-13-01'], 'date'],
    'year zero' => [['date' => '0000-01-01'], 'date'],
    'date array' => [['date' => ['2026-08-30']], 'date'],
    'invalid timezone' => [['tz' => 'Not/AZone'], 'tz'],
    'offset timezone' => [['tz' => '+03:00'], 'tz'],
    'timezone array' => [['tz' => ['UTC']], 'tz'],
    'zero page' => [['page' => 0], 'page'],
    'negative page' => [['page' => -1], 'page'],
    'fractional page' => [['page' => 1.5], 'page'],
    'text page' => [['page' => 'abc'], 'page'],
    'zero per page' => [['per_page' => 0], 'per_page'],
    'too many per page' => [['per_page' => 101], 'per_page'],
    'fractional per page' => [['per_page' => 1.5], 'per_page'],
    'text per page' => [['per_page' => 'abc'], 'per_page'],
]);

it('accepts a leap date and returns normal empty pagination', function () {
    $this->actingAs(User::factory()->create())
        ->getJson(dashboardDayUrl(['date' => '2024-02-29']))
        ->assertOk()->assertExactJson([
            'success' => true,
            'message' => 'Solved questions retrieved successfully',
            'data' => [],
            'meta' => [
                'current_page' => 1, 'per_page' => 12, 'total' => 0,
                'last_page' => 1, 'from' => null, 'to' => null,
            ],
        ]);
});

it('defaults to UTC and preserves the dashboard empty-timezone convention', function () {
    $user = User::factory()->create();
    $question = Question::factory()->create();
    recordDashboardDaySolve($user, $question, '2026-08-30 23:30:00');

    $this->actingAs($user);
    $utc = $this->getJson(dashboardDayUrl(['tz' => 'UTC']))->assertOk()->json();
    expect($this->getJson(dashboardDayUrl())->assertOk()->json())->toBe($utc);
    expect($this->getJson(dashboardDayUrl(['tz' => '']))->assertOk()->json())->toBe($utc);
    $this->getJson(dashboardDayUrl(['tz' => 'Asia/Hebron']))->assertOk()
        ->assertJsonPath('meta.total', 0);
    assertDashboardDayTotal($user, '2026-08-30', 'UTC', 1);
});

it('uses inclusive local midnight and exclusive next midnight across timezone transitions', function (
    string $date, string $timezone, string $start, string $end
) {
    $this->travelTo(Carbon::parse(substr($date, 0, 4).'-12-31 12:00:00', 'UTC'));
    $user = User::factory()->create();
    $before = Question::factory()->create();
    $first = Question::factory()->create();
    $last = Question::factory()->create();
    $after = Question::factory()->create();

    recordDashboardDaySolve($user, $before, Carbon::parse($start, 'UTC')->subSecond()->toDateTimeString());
    recordDashboardDaySolve($user, $first, $start);
    recordDashboardDaySolve($user, $last, Carbon::parse($end, 'UTC')->subSecond()->toDateTimeString());
    recordDashboardDaySolve($user, $after, $end);

    $response = $this->actingAs($user)->getJson(dashboardDayUrl(['date' => $date, 'tz' => $timezone]))
        ->assertOk()->assertJsonPath('meta.total', 2);
    expect(array_column($response->json('data'), 'id'))->toBe([$last->id, $first->id]);
    assertDashboardDayTotal($user, $date, $timezone, 2);
})->with([
    'Hebron crosses UTC midnight' => ['2026-08-30', 'Asia/Hebron', '2026-08-29 21:00:00', '2026-08-30 21:00:00'],
    'UTC' => ['2026-08-30', 'UTC', '2026-08-30 00:00:00', '2026-08-31 00:00:00'],
    '23-hour day' => ['2026-03-08', 'America/New_York', '2026-03-08 05:00:00', '2026-03-09 04:00:00'],
    '25-hour day' => ['2026-11-01', 'America/New_York', '2026-11-01 04:00:00', '2026-11-02 05:00:00'],
    'midnight jump' => ['2026-03-08', 'America/Havana', '2026-03-08 05:00:00', '2026-03-09 04:00:00'],
    'fractional offset' => ['2026-08-30', 'Asia/Kathmandu', '2026-08-29 18:15:00', '2026-08-30 18:15:00'],
]);

it('uses solved_at rather than submission timestamps and never duplicates repeated attempts', function () {
    $user = User::factory()->create();
    $question = Question::factory()->create();
    foreach (['2026-08-29 23:59:00', '2026-08-30 10:00:00', '2026-08-31 10:00:00'] as $instant) {
        Submission::factory()->create([
            'user_id' => $user->id, 'question_id' => $question->id,
            'status' => SubmissionStatus::Accepted, 'created_at' => $instant,
        ]);
    }
    recordDashboardDaySolve($user, $question, '2026-08-30 00:01:00');
    $user->solvedQuestions()->firstOrCreate(['question_id' => $question->id]);
    Submission::factory()->create([
        'user_id' => $user->id, 'status' => SubmissionStatus::Accepted,
        'created_at' => '2026-08-30 10:00:00',
    ]);
    $this->assertDatabaseCount('user_solved_questions', 1);

    assertDashboardDayTotal($user, '2026-08-30', 'UTC', 1);
    assertDashboardDayTotal($user, '2026-08-29', 'UTC', 0);
    assertDashboardDayTotal($user, '2026-08-31', 'UTC', 0);
});

it('preserves calendar eligibility for changed question types and deleted questions', function () {
    $user = User::factory()->create();
    foreach (['cp', 'oop', 'sql'] as $type) {
        $question = Question::factory()->create();
        recordDashboardDaySolve($user, $question, '2026-08-30 10:00:00');
        $question->update(['question_type' => $type]);
    }
    $deleted = Question::factory()->create();
    recordDashboardDaySolve($user, $deleted, '2026-08-30 10:00:00');
    $deleted->delete();

    assertDashboardDayTotal($user, '2026-08-30', 'UTC', 3);
    $response = $this->getJson(dashboardDayUrl())->assertOk();
    expect(array_column($response->json('data'), 'question_type'))->toBe(['sql', 'oop', 'cp']);
});

it('paginates deterministically by solve time and then question id', function () {
    $user = User::factory()->create();
    $questions = Question::factory()->count(25)->create();
    foreach ($questions as $question) {
        recordDashboardDaySolve($user, $question, '2026-08-30 10:00:00');
    }
    // The oldest question was solved latest, so it must sort first.
    $user->solvedQuestions()->where('question_id', $questions->first()->id)
        ->update(['solved_at' => '2026-08-30 11:00:00']);
    $expected = [$questions->first()->id, ...$questions->slice(1)->reverse()->pluck('id')->all()];
    $actual = [];
    $this->actingAs($user);
    foreach ([1 => 12, 2 => 12, 3 => 1] as $page => $count) {
        $response = $this->getJson(dashboardDayUrl(['page' => $page]))
            ->assertOk()->assertJsonCount($count, 'data')
            ->assertJsonPath('meta.current_page', $page)
            ->assertJsonPath('meta.per_page', 12)
            ->assertJsonPath('meta.total', 25)
            ->assertJsonPath('meta.last_page', 3)
            ->assertJsonPath('meta.from', ($page - 1) * 12 + 1)
            ->assertJsonPath('meta.to', min($page * 12, 25));
        array_push($actual, ...array_column($response->json('data'), 'id'));
    }
    expect($actual)->toBe($expected);
    $this->getJson(dashboardDayUrl(['page' => 4]))->assertOk()
        ->assertJsonPath('data', [])->assertJsonPath('meta.total', 25)
        ->assertJsonPath('meta.from', null)->assertJsonPath('meta.to', null);
    $this->getJson('/api/dashboard/solved-questions?date=2026-08-30')->assertOk()
        ->assertJsonPath('meta.per_page', 15);
    assertDashboardDayTotal($user, '2026-08-30', 'UTC', 25);
});

it('exposes only the existing question summary and safe relationship fields', function () {
    $user = User::factory()->create();
    $question = Question::factory()->sql()->create([
        'title' => 'Safe summary', 'difficulty' => 'easy',
        'time_limit_ms' => 1000, 'memory_limit_mb' => 256,
    ]);
    $tag = Tag::factory()->create(['name' => 'Arrays']);
    $company = Company::factory()->create();
    $question->tags()->attach($tag);
    $question->companies()->attach($company);
    recordDashboardDaySolve($user, $question, '2026-08-30 10:00:00');

    $this->actingAs($user)->getJson(dashboardDayUrl())->assertOk()->assertExactJson([
        'success' => true,
        'message' => 'Solved questions retrieved successfully',
        'data' => [[
            'id' => $question->id, 'title' => 'Safe summary',
            'difficulty' => 'easy', 'question_type' => 'sql',
            'is_solved' => true, 'time_limit_ms' => 1000, 'memory_limit_mb' => 256,
            'tags' => [['id' => $tag->id, 'name' => 'Arrays']],
            'companies' => [['id' => $company->id, 'name' => $company->name, 'logo_path' => $company->logo_path]],
        ]],
        'meta' => [
            'current_page' => 1, 'per_page' => 12, 'total' => 1,
            'last_page' => 1, 'from' => 1, 'to' => 1,
        ],
    ]);
});
