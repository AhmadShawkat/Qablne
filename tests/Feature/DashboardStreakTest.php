<?php

use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

/**
 * Record a solve for a user on an exact instant. solved_at is not fillable and
 * defaults to the DB clock via useCurrent(), so we force it explicitly to place
 * the solve on a chosen day — Carbon time-travel does not affect the DB default.
 */
function solveOn(User $user, Question $question, string $solvedAtUtc): void
{
    $row = $user->solvedQuestions()->create(['question_id' => $question->id]);
    $row->forceFill(['solved_at' => Carbon::parse($solvedAtUtc, 'UTC')])->save();
}

/** Freeze "now" so the streak's notion of "today" is deterministic. */
function freezeNow(string $utc = '2026-09-04 12:00:00'): void
{
    test()->travelTo(Carbon::parse($utc, 'UTC'));
}

it('returns a zero streak and empty calendar for a brand-new account', function () {
    freezeNow();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson('/api/dashboard/progress')
        ->assertOk()
        ->assertJsonPath('data.streak', 0)
        ->assertJsonPath('data.calendar', []);
});

it('exposes streak and calendar in the response structure', function () {
    freezeNow();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson('/api/dashboard/progress')
        ->assertOk()
        ->assertJsonStructure([
            'data' => [
                'streak',
                'calendar',
            ],
        ]);
});

it('counts a contiguous run of solve days ending today as the streak', function () {
    freezeNow('2026-09-04 12:00:00');
    $user = User::factory()->create();

    foreach (['2026-09-02', '2026-09-03', '2026-09-04'] as $day) {
        solveOn($user, Question::factory()->create(), "$day 09:00:00");
    }

    $this->actingAs($user)
        ->getJson('/api/dashboard/progress?tz=UTC')
        ->assertOk()
        ->assertJsonPath('data.streak', 3);
});

it('counts only the most recent unbroken run when an earlier run is broken by a gap', function () {
    freezeNow('2026-09-04 12:00:00');
    $user = User::factory()->create();

    // An older 3-day run, a full gap day (09-01), then a fresh 2-day run to today.
    foreach (['2026-08-28', '2026-08-29', '2026-08-30', '2026-09-03', '2026-09-04'] as $day) {
        solveOn($user, Question::factory()->create(), "$day 09:00:00");
    }

    $this->actingAs($user)
        ->getJson('/api/dashboard/progress?tz=UTC')
        ->assertOk()
        ->assertJsonPath('data.streak', 2);
});

it('keeps the streak alive when today has no solve yet but yesterday does (grace)', function () {
    freezeNow('2026-09-04 12:00:00');
    $user = User::factory()->create();

    // Nothing today; a 2-day run ending yesterday.
    foreach (['2026-09-02', '2026-09-03'] as $day) {
        solveOn($user, Question::factory()->create(), "$day 09:00:00");
    }

    $this->actingAs($user)
        ->getJson('/api/dashboard/progress?tz=UTC')
        ->assertOk()
        ->assertJsonPath('data.streak', 2);
});

it('resets the streak to zero once a full day has been missed', function () {
    freezeNow('2026-09-04 12:00:00');
    $user = User::factory()->create();

    // Last solve was two days ago; both yesterday and today are empty.
    solveOn($user, Question::factory()->create(), '2026-09-02 09:00:00');

    $this->actingAs($user)
        ->getJson('/api/dashboard/progress?tz=UTC')
        ->assertOk()
        ->assertJsonPath('data.streak', 0);
});

it('aggregates multiple solves on the same day into one calendar entry and one streak day', function () {
    freezeNow('2026-09-04 12:00:00');
    $user = User::factory()->create();

    // Three distinct questions solved today.
    solveOn($user, Question::factory()->create(), '2026-09-04 08:00:00');
    solveOn($user, Question::factory()->create(), '2026-09-04 10:00:00');
    solveOn($user, Question::factory()->create(), '2026-09-04 11:00:00');

    $response = $this->actingAs($user)
        ->getJson('/api/dashboard/progress?tz=UTC')
        ->assertOk()
        ->assertJsonPath('data.streak', 1);

    $calendar = $response->json('data.calendar');
    expect($calendar)->toHaveCount(1)
        ->and($calendar[0])->toMatchArray(['date' => '2026-09-04', 'count' => 3]);
});

it('excludes previous-year solves from the current-year calendar', function () {
    freezeNow('2026-09-04 12:00:00');
    $user = User::factory()->create();

    solveOn($user, Question::factory()->create(), '2025-12-20 09:00:00'); // last year
    solveOn($user, Question::factory()->create(), '2026-03-15 09:00:00'); // this year

    $response = $this->actingAs($user)
        ->getJson('/api/dashboard/progress?tz=UTC')
        ->assertOk();

    $dates = collect($response->json('data.calendar'))->pluck('date')->all();
    expect($dates)->toBe(['2026-03-15']);
});

it('buckets a solve onto its local day, so timezone shifts which day it falls on', function () {
    freezeNow('2026-09-04 12:00:00');
    $user = User::factory()->create();

    // 2026-01-01 02:00 UTC. In UTC this is Jan 1 (current year). In New York
    // (UTC-5) it is 2025-12-31 21:00 — the previous year, so it drops out.
    solveOn($user, Question::factory()->create(), '2026-01-01 02:00:00');

    $utcDates = collect(
        $this->actingAs($user)
            ->getJson('/api/dashboard/progress?tz=UTC')
            ->assertOk()
            ->json('data.calendar')
    )->pluck('date')->all();
    expect($utcDates)->toBe(['2026-01-01']);

    $nyDates = collect(
        $this->actingAs($user)
            ->getJson('/api/dashboard/progress?tz=America/New_York')
            ->assertOk()
            ->json('data.calendar')
    )->pluck('date')->all();
    expect($nyDates)->toBe([]);
});

it('rejects an invalid timezone with a 422', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson('/api/dashboard/progress?tz=Not/AZone')
        ->assertStatus(422);
});

it('defaults to UTC when no timezone is supplied', function () {
    freezeNow('2026-09-04 12:00:00');
    $user = User::factory()->create();

    solveOn($user, Question::factory()->create(), '2026-09-04 09:00:00');

    $this->actingAs($user)
        ->getJson('/api/dashboard/progress')
        ->assertOk()
        ->assertJsonPath('data.streak', 1)
        ->assertJsonPath('data.calendar.0.date', '2026-09-04');
});
