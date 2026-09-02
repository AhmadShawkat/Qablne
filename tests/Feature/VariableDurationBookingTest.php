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
        'hour_price' => 60,
        'currency' => 'USD',
        'timezone' => 'Asia/Hebron',
        'is_active' => true,
    ]);
});

afterEach(function () {
    CarbonImmutable::setTestNow();
});

it('defaults omitted availability and appointment durations to 60 minutes', function () {
    $this->actingAs($this->providerUser)
        ->postJson('/api/provider/availability', [
            'is_recurring' => true,
            'day_of_week' => 3,
            'start_time' => '10:00',
            'end_time' => '11:00',
        ])
        ->assertCreated()
        ->assertJsonPath('data.slot_duration_minutes', 60);

    $slot = $this->actingAs($this->student)
        ->getJson("/api/providers/{$this->provider->id}/availability?from_date=2026-08-05&to_date=2026-08-05")
        ->assertOk()
        ->assertJsonPath('data.0.duration_minutes', 60)
        ->json('data.0');

    $this->actingAs($this->student)
        ->postJson('/api/appointments', [
            'provider_id' => $this->provider->id,
            'starts_at' => $slot['starts_at'],
        ])
        ->assertCreated()
        ->assertJsonPath('data.duration_minutes', 60)
        ->assertJsonPath('data.total_price', 60);
});

it('accepts each supported availability duration', function (int $duration, string $endTime) {
    $this->actingAs($this->providerUser)
        ->postJson('/api/provider/availability', [
            'is_recurring' => false,
            'specific_date' => '2026-08-05',
            'start_time' => '10:00',
            'end_time' => $endTime,
            'slot_duration_minutes' => $duration,
        ])
        ->assertCreated()
        ->assertJsonPath('data.slot_duration_minutes', $duration);

    $this->assertDatabaseHas('provider_availabilities', [
        'provider_id' => $this->provider->id,
        'slot_duration_minutes' => $duration,
    ]);
})->with([
    '30 minutes' => [30, '10:30'],
    '60 minutes' => [60, '11:00'],
    '90 minutes' => [90, '11:30'],
]);

it('rejects unsupported durations and windows shorter than one slot', function () {
    foreach ([15, 45, 120] as $duration) {
        $this->actingAs($this->providerUser)
            ->postJson('/api/provider/availability', [
                'is_recurring' => false,
                'specific_date' => '2026-08-05',
                'start_time' => '10:00',
                'end_time' => '12:00',
                'slot_duration_minutes' => $duration,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('slot_duration_minutes');
    }

    $this->withHeader('Accept-Language', 'ar-PS')
        ->actingAs($this->providerUser)
        ->postJson('/api/provider/availability', [
            'is_recurring' => false,
            'specific_date' => '2026-08-05',
            'start_time' => '10:00',
            'end_time' => '10:30',
            'slot_duration_minutes' => 60,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('end_time');
});

it('expands mixed duration rules chronologically and discards incomplete remainders', function () {
    ProviderAvailability::factory()->oneTime()->create([
        'provider_id' => $this->provider->id,
        'specific_date' => '2026-08-05',
        'start_time' => '09:00:00',
        'end_time' => '10:30:00',
        'slot_duration_minutes' => 30,
    ]);
    ProviderAvailability::factory()->oneTime()->create([
        'provider_id' => $this->provider->id,
        'specific_date' => '2026-08-05',
        'start_time' => '14:00:00',
        'end_time' => '16:00:00',
        'slot_duration_minutes' => 90,
    ]);

    $response = $this->actingAs($this->student)
        ->getJson("/api/providers/{$this->provider->id}/availability?from_date=2026-08-05&to_date=2026-08-05")
        ->assertOk()
        ->assertJsonCount(4, 'data');

    expect(collect($response->json('data'))->map(fn (array $slot): array => [
        'start_time' => $slot['start_time'],
        'end_time' => $slot['end_time'],
        'duration_minutes' => $slot['duration_minutes'],
    ])->all())->toBe([
        ['start_time' => '09:00', 'end_time' => '09:30', 'duration_minutes' => 30],
        ['start_time' => '09:30', 'end_time' => '10:00', 'duration_minutes' => 30],
        ['start_time' => '10:00', 'end_time' => '10:30', 'duration_minutes' => 30],
        ['start_time' => '14:00', 'end_time' => '15:30', 'duration_minutes' => 90],
    ]);
});

it('blocks every overlapping variable slot while allowing adjacent slots', function () {
    ProviderAvailability::factory()->oneTime()->create([
        'provider_id' => $this->provider->id,
        'specific_date' => '2026-08-05',
        'start_time' => '10:00:00',
        'end_time' => '12:00:00',
        'slot_duration_minutes' => 30,
    ]);

    $blockedStart = CarbonImmutable::parse('2026-08-05 07:15:00', 'UTC');
    Appointment::factory()->for($this->provider)->for($this->student, 'student')->create([
        'starts_at' => $blockedStart,
        'ends_at' => $blockedStart->addMinutes(30),
        'status' => 'pending',
    ]);

    $response = $this->actingAs($this->student)
        ->getJson("/api/providers/{$this->provider->id}/availability?from_date=2026-08-05&to_date=2026-08-05")
        ->assertOk();

    expect(collect($response->json('data'))->pluck('starts_at')->all())->toBe([
        '2026-08-05T08:00:00Z',
        '2026-08-05T08:30:00Z',
    ]);

    $blocked = Appointment::query()->firstOrFail();
    $blocked->update([
        'starts_at' => CarbonImmutable::parse('2026-08-05 07:30:00', 'UTC'),
        'ends_at' => CarbonImmutable::parse('2026-08-05 08:30:00', 'UTC'),
    ]);

    $this->actingAs($this->student)
        ->getJson("/api/providers/{$this->provider->id}/availability?from_date=2026-08-05&to_date=2026-08-05")
        ->assertOk()
        ->assertJsonPath('data.0.starts_at', '2026-08-05T07:00:00Z');
});

it('terminal appointments release variable duration slots', function (string $status) {
    ProviderAvailability::factory()->oneTime()->create([
        'provider_id' => $this->provider->id,
        'specific_date' => '2026-08-05',
        'start_time' => '10:00:00',
        'end_time' => '11:30:00',
        'slot_duration_minutes' => 90,
    ]);
    $startsAt = CarbonImmutable::parse('2026-08-05 07:00:00', 'UTC');
    Appointment::factory()->for($this->provider)->for($this->student, 'student')->create([
        'starts_at' => $startsAt,
        'ends_at' => $startsAt->addMinutes(90),
        'status' => $status,
    ]);

    $this->actingAs($this->student)
        ->getJson("/api/providers/{$this->provider->id}/availability?from_date=2026-08-05&to_date=2026-08-05")
        ->assertOk()
        ->assertJsonCount(1, 'data');
})->with(['cancelled', 'completed', 'no_show']);

it('books exact supported durations with prorated totals', function (int $duration) {
    ProviderAvailability::factory()->oneTime()->create([
        'provider_id' => $this->provider->id,
        'specific_date' => '2026-08-05',
        'start_time' => '10:00:00',
        'end_time' => CarbonImmutable::parse('10:00')->addMinutes($duration)->format('H:i:s'),
        'slot_duration_minutes' => $duration,
    ]);

    $response = $this->actingAs($this->student)
        ->postJson('/api/appointments', [
            'provider_id' => $this->provider->id,
            'starts_at' => '2026-08-05T07:00:00Z',
            'duration_minutes' => $duration,
        ])
        ->assertCreated()
        ->assertJsonPath('data.duration_minutes', $duration)
        ->assertJsonPath('data.total_price', $duration);

    $appointment = Appointment::query()->findOrFail($response->json('data.id'));

    expect($appointment->starts_at->diffInMinutes($appointment->ends_at))->toEqual($duration);
})->with([30, 60, 90]);

it('rejects mismatched durations stale rules and overlapping reservations', function () {
    $availability = ProviderAvailability::factory()->oneTime()->create([
        'provider_id' => $this->provider->id,
        'specific_date' => '2026-08-05',
        'start_time' => '10:00:00',
        'end_time' => '11:30:00',
        'slot_duration_minutes' => 90,
    ]);

    $payload = [
        'provider_id' => $this->provider->id,
        'starts_at' => '2026-08-05T07:00:00Z',
    ];

    $this->actingAs($this->student)
        ->postJson('/api/appointments', $payload + ['duration_minutes' => 60])
        ->assertConflict();

    $availability->delete();

    $this->actingAs($this->student)
        ->postJson('/api/appointments', $payload + ['duration_minutes' => 90])
        ->assertConflict();
});

it('validates appointment durations and rejects partially overlapping bookings', function () {
    foreach ([15, 45, 120] as $duration) {
        $this->actingAs($this->student)
            ->postJson('/api/appointments', [
                'provider_id' => $this->provider->id,
                'starts_at' => '2026-08-05T07:00:00Z',
                'duration_minutes' => $duration,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('duration_minutes');
    }

    ProviderAvailability::factory()->oneTime()->create([
        'provider_id' => $this->provider->id,
        'specific_date' => '2026-08-05',
        'start_time' => '10:00:00',
        'end_time' => '11:30:00',
        'slot_duration_minutes' => 90,
    ]);
    ProviderAvailability::factory()->oneTime()->create([
        'provider_id' => $this->provider->id,
        'specific_date' => '2026-08-05',
        'start_time' => '11:00:00',
        'end_time' => '11:30:00',
        'slot_duration_minutes' => 30,
    ]);

    $this->actingAs($this->student)
        ->postJson('/api/appointments', [
            'provider_id' => $this->provider->id,
            'starts_at' => '2026-08-05T07:00:00Z',
            'duration_minutes' => 90,
        ])
        ->assertCreated();

    $this->actingAs(User::factory()->create(['role' => 'user']))
        ->postJson('/api/appointments', [
            'provider_id' => $this->provider->id,
            'starts_at' => '2026-08-05T08:00:00Z',
            'duration_minutes' => 30,
        ])
        ->assertConflict();
});

it('preserves real slot durations across a daylight saving transition', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-03-01 12:00:00', 'UTC'));
    $this->provider->update(['timezone' => 'America/New_York']);

    ProviderAvailability::factory()->oneTime()->create([
        'provider_id' => $this->provider->id,
        'specific_date' => '2026-03-08',
        'start_time' => '01:00:00',
        'end_time' => '04:00:00',
        'slot_duration_minutes' => 30,
    ]);

    $response = $this->actingAs($this->student)
        ->getJson("/api/providers/{$this->provider->id}/availability?from_date=2026-03-08&to_date=2026-03-08")
        ->assertOk()
        ->assertJsonCount(4, 'data');

    expect(collect($response->json('data'))->pluck('start_time')->all())->toBe([
        '01:00',
        '01:30',
        '03:00',
        '03:30',
    ])->and(collect($response->json('data'))->every(function (array $slot): bool {
        return CarbonImmutable::parse($slot['starts_at'])
            ->diffInMinutes(CarbonImmutable::parse($slot['ends_at'])) === 30.0;
    }))->toBeTrue();
});
