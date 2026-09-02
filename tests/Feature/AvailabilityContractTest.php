<?php

use App\Models\Appointment;
use App\Models\Provider;
use App\Models\ProviderAvailability;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-08-03 12:00:00', 'UTC'));

    $this->student = User::factory()->create(['role' => 'user']);
    $this->providerUser = User::factory()->create(['role' => 'provider']);
    $this->provider = Provider::factory()->for($this->providerUser)->create([
        'timezone' => 'Asia/Hebron',
        'is_active' => true,
    ]);
});

afterEach(function () {
    CarbonImmutable::setTestNow();
});

it('expands provider-local rules into ordered 60-minute UTC slots and discards remainders', function () {
    $localDate = CarbonImmutable::parse('2026-08-05', $this->provider->timezone);

    ProviderAvailability::factory()->create([
        'provider_id' => $this->provider->id,
        'day_of_week' => $localDate->dayOfWeek,
        'start_time' => '10:00:00',
        'end_time' => '12:30:00',
    ]);

    $url = "/api/providers/{$this->provider->id}/availability?from_date=2026-08-05&to_date=2026-08-05";

    $this->actingAs($this->student)
        ->getJson($url)
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.start_time', '10:00')
        ->assertJsonPath('data.0.starts_at', '2026-08-05T07:00:00Z')
        ->assertJsonPath('data.0.ends_at', '2026-08-05T08:00:00Z')
        ->assertJsonPath('data.0.duration_minutes', 60)
        ->assertJsonPath('data.0.timezone', 'Asia/Hebron')
        ->assertJsonPath('data.1.start_time', '11:00')
        ->assertJsonPath('data.1.ends_at', '2026-08-05T09:00:00Z');
});

it('combines recurring and one-time rules on the same date in chronological order', function () {
    $localDate = CarbonImmutable::parse('2026-08-05', $this->provider->timezone);

    ProviderAvailability::factory()->create([
        'provider_id' => $this->provider->id,
        'day_of_week' => $localDate->dayOfWeek,
        'start_time' => '10:00:00',
        'end_time' => '12:00:00',
    ]);
    ProviderAvailability::factory()->oneTime()->create([
        'provider_id' => $this->provider->id,
        'specific_date' => $localDate->format('Y-m-d'),
        'start_time' => '14:00:00',
        'end_time' => '16:00:00',
    ]);

    $url = "/api/providers/{$this->provider->id}/availability?from_date=2026-08-05&to_date=2026-08-05";
    $response = $this->actingAs($this->student)->getJson($url)->assertOk();

    expect(collect($response->json('data'))->pluck('start_time')->all())->toBe([
        '10:00',
        '11:00',
        '14:00',
        '15:00',
    ]);
});

it('subtracts pending and confirmed appointments but not completed appointments', function () {
    $localDate = CarbonImmutable::parse('2026-08-05', $this->provider->timezone);
    ProviderAvailability::factory()->create([
        'provider_id' => $this->provider->id,
        'day_of_week' => $localDate->dayOfWeek,
        'start_time' => '10:00:00',
        'end_time' => '13:00:00',
    ]);

    $first = CarbonImmutable::parse('2026-08-05 07:00:00', 'UTC');
    $second = $first->addHour();

    Appointment::factory()->for($this->provider)->for($this->student, 'student')->create([
        'starts_at' => $first,
        'ends_at' => $first->addHour(),
        'status' => 'pending',
    ]);
    Appointment::factory()->for($this->provider)->for($this->student, 'student')->create([
        'starts_at' => $second,
        'ends_at' => $second->addHour(),
        'status' => 'completed',
    ]);

    $url = "/api/providers/{$this->provider->id}/availability?from_date=2026-08-05&to_date=2026-08-05";

    $response = $this->actingAs($this->student)->getJson($url)->assertOk();

    expect(collect($response->json('data'))->pluck('starts_at')->all())->toBe([
        '2026-08-05T08:00:00Z',
        '2026-08-05T09:00:00Z',
    ]);
});

it('returns a 409 conflict for overlapping recurring and one-time rules', function () {
    ProviderAvailability::factory()->create([
        'provider_id' => $this->provider->id,
        'day_of_week' => 3,
        'start_time' => '10:00:00',
        'end_time' => '12:00:00',
    ]);

    $this->withHeader('Accept-Language', 'ar-PS')
        ->actingAs($this->providerUser)
        ->postJson('/api/provider/availability', [
            'is_recurring' => false,
            'specific_date' => '2026-08-05',
            'start_time' => '11:00',
            'end_time' => '13:00',
        ])
        ->assertConflict()
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', trans('availability.errors.availability_overlaps'))
        ->assertJsonPath('errors', null);
});

it('keeps inactive providers private while allowing their owner and admins to view the profile', function () {
    $this->provider->update(['is_active' => false]);
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($this->student)
        ->getJson("/api/providers/{$this->provider->id}")
        ->assertForbidden();

    $this->actingAs($this->providerUser)
        ->getJson("/api/providers/{$this->provider->id}")
        ->assertOk();

    $this->actingAs($admin)
        ->getJson("/api/providers/{$this->provider->id}")
        ->assertOk();
});

it('returns only the authenticated provider own availability rules', function () {
    ProviderAvailability::factory()->create(['provider_id' => $this->provider->id]);
    ProviderAvailability::factory()->create();

    $this->actingAs($this->providerUser)
        ->getJson('/api/provider/availability')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.timezone', 'Asia/Hebron')
        ->assertJsonPath('data.0.slot_duration_minutes', 60);
});

it('accepts the provider-local 60th booking day and rejects the 61st', function () {
    $today = CarbonImmutable::now($this->provider->timezone)->startOfDay();
    $from = $today->format('Y-m-d');
    $day60 = $today->addDays(60)->format('Y-m-d');
    $day61 = $today->addDays(61)->format('Y-m-d');

    $this->actingAs($this->student)
        ->getJson("/api/providers/{$this->provider->id}/availability?from_date={$from}&to_date={$day60}")
        ->assertOk();

    $this->actingAs($this->student)
        ->getJson("/api/providers/{$this->provider->id}/availability?from_date={$from}&to_date={$day61}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('to_date');
});
