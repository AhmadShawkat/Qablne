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
    $this->otherStudent = User::factory()->create(['role' => 'user']);
    $this->providerUser = User::factory()->create(['role' => 'provider']);
    $this->provider = Provider::factory()->for($this->providerUser)->create([
        'hour_price' => 60,
        'currency' => 'USD',
        'timezone' => 'Asia/Hebron',
        'is_active' => true,
    ]);
    $this->startsAt = CarbonImmutable::parse('2026-08-05 07:00:00', 'UTC');

    ProviderAvailability::factory()->create([
        'provider_id' => $this->provider->id,
        'day_of_week' => 3,
        'start_time' => '10:00:00',
        'end_time' => '13:00:00',
    ]);
});

afterEach(function () {
    CarbonImmutable::setTestNow();
});

it('books an exact provider-local slot as UTC and derives its 60-minute end', function () {
    $response = $this->actingAs($this->student)
        ->postJson('/api/appointments', [
            'provider_id' => $this->provider->id,
            'starts_at' => '2026-08-05T10:00:00+03:00',
            'notes' => 'Mock interview',
        ])
        ->assertCreated()
        ->assertJsonPath('data.starts_at', '2026-08-05T07:00:00Z')
        ->assertJsonPath('data.ends_at', '2026-08-05T08:00:00Z')
        ->assertJsonPath('data.provider_timezone', 'Asia/Hebron')
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.price_at_booking', 60)
        ->assertJsonPath('data.duration_minutes', 60)
        ->assertJsonPath('data.total_price', 60)
        ->assertJsonPath('data.currency', 'USD');

    $appointment = Appointment::findOrFail($response->json('data.id'));

    expect($appointment->starts_at->equalTo($this->startsAt))->toBeTrue()
        ->and($appointment->ends_at->equalTo($this->startsAt->addHour()))->toBeTrue();
});

it('rejects past arbitrary and inactive-provider bookings with 409 conflicts', function () {
    $this->actingAs($this->student)
        ->postJson('/api/appointments', [
            'provider_id' => $this->provider->id,
            'starts_at' => '2026-08-02T10:00:00Z',
        ])
        ->assertConflict();

    $this->actingAs($this->student)
        ->postJson('/api/appointments', [
            'provider_id' => $this->provider->id,
            'starts_at' => '2026-08-05T07:30:00Z',
        ])
        ->assertConflict();

    $this->provider->update(['is_active' => false]);

    $this->actingAs($this->student)
        ->postJson('/api/appointments', [
            'provider_id' => $this->provider->id,
            'starts_at' => '2026-08-05T07:00:00Z',
        ])
        ->assertConflict();
});

it('allows only one active reservation and makes a cancelled slot available again', function () {
    $payload = [
        'provider_id' => $this->provider->id,
        'starts_at' => '2026-08-05T07:00:00Z',
    ];

    $firstId = $this->actingAs($this->student)
        ->postJson('/api/appointments', $payload)
        ->assertCreated()
        ->json('data.id');

    $this->actingAs($this->otherStudent)
        ->postJson('/api/appointments', $payload)
        ->assertConflict()
        ->assertJsonPath('success', false)
        ->assertJsonPath('errors', null);

    $this->actingAs($this->student)
        ->putJson("/api/appointments/{$firstId}/cancel", ['cancellation_note' => 'Changed plans'])
        ->assertOk()
        ->assertJsonPath('data.status', 'cancelled');

    $this->actingAs($this->otherStudent)
        ->postJson('/api/appointments', $payload)
        ->assertCreated();

    expect(Appointment::where('status', 'pending')->count())->toBe(1)
        ->and(Appointment::where('status', 'cancelled')->count())->toBe(1);
});

it('isolates appointment lists and returns only the documented safe shape', function () {
    $own = Appointment::factory()->for($this->provider)->for($this->student, 'student')->create([
        'starts_at' => $this->startsAt,
        'ends_at' => $this->startsAt->addHour(),
        'status' => 'confirmed',
        'meeting_link' => 'https://meet.example/secret',
    ]);
    $otherStart = $this->startsAt->addHour();
    $other = Appointment::factory()->for($this->provider)->for($this->otherStudent, 'student')->create([
        'starts_at' => $otherStart,
        'ends_at' => $otherStart->addHour(),
        'status' => 'pending',
    ]);

    $response = $this->actingAs($this->student)
        ->getJson('/api/appointments?per_page=10')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $own->id)
        ->assertJsonPath('data.0.meeting_link', 'https://meet.example/secret')
        ->assertJsonStructure(['meta' => ['current_page', 'per_page', 'total', 'last_page']]);

    expect($response->json('data.0'))->not->toHaveKeys([
        'date',
        'start_time',
        'end_time',
        'created_at',
        'updated_at',
    ])->and($response->json('data.0.provider.user'))->toHaveKeys(['id', 'name'])
        ->not->toHaveKeys(['email', 'password']);

    $this->actingAs($this->student)
        ->getJson("/api/appointments/{$other->id}")
        ->assertForbidden();

    $this->actingAs($this->providerUser)
        ->getJson('/api/appointments')
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)
        ->getJson('/api/appointments')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('enforces confirmation completion and one-time provider payment transitions', function () {
    $appointment = Appointment::factory()->for($this->provider)->for($this->student, 'student')->create([
        'starts_at' => $this->startsAt,
        'ends_at' => $this->startsAt->addHour(),
        'status' => 'pending',
    ]);

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)
        ->putJson("/api/appointments/{$appointment->id}/cancel")
        ->assertForbidden();

    $this->actingAs($this->student)
        ->putJson("/api/appointments/{$appointment->id}/confirm", [
            'meeting_link' => 'https://meet.example/room',
        ])
        ->assertForbidden();

    $this->actingAs($this->providerUser)
        ->putJson("/api/appointments/{$appointment->id}/confirm", [
            'meeting_link' => 'https://meet.example/room',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'confirmed');

    $this->actingAs($this->providerUser)
        ->putJson("/api/appointments/{$appointment->id}/complete")
        ->assertOk()
        ->assertJsonPath('data.status', 'completed');

    $this->actingAs($this->student)
        ->putJson("/api/appointments/{$appointment->id}/payment")
        ->assertForbidden();

    $this->actingAs($this->providerUser)
        ->putJson("/api/appointments/{$appointment->id}/payment")
        ->assertOk()
        ->assertJsonPath('data.payment_confirmed', true);

    $this->actingAs($this->providerUser)
        ->putJson("/api/appointments/{$appointment->id}/payment")
        ->assertConflict();
});

it('allows only the provider to mark a started confirmed appointment as no-show', function () {
    $pastStart = CarbonImmutable::now('UTC')->subHours(2);
    $past = Appointment::factory()->for($this->provider)->for($this->student, 'student')->create([
        'starts_at' => $pastStart,
        'ends_at' => $pastStart->addHour(),
        'status' => 'confirmed',
    ]);

    $this->actingAs($this->student)
        ->putJson("/api/appointments/{$past->id}/no-show")
        ->assertForbidden();

    $this->actingAs($this->providerUser)
        ->putJson("/api/appointments/{$past->id}/no-show")
        ->assertOk()
        ->assertJsonPath('data.status', 'no_show');

    $future = Appointment::factory()->for($this->provider)->for($this->student, 'student')->create([
        'starts_at' => $this->startsAt,
        'ends_at' => $this->startsAt->addHour(),
        'status' => 'confirmed',
    ]);

    $this->actingAs($this->providerUser)
        ->putJson("/api/appointments/{$future->id}/no-show")
        ->assertConflict();
});

it('keeps appointment validation and role failures semantic', function () {
    $this->actingAs($this->student)
        ->postJson('/api/appointments', [
            'provider_id' => $this->provider->id,
            'starts_at' => 'not-a-timestamp',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('starts_at');

    $this->actingAs($this->student)
        ->getJson('/api/appointments?status=unknown')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('status');

    $this->actingAs($this->providerUser)
        ->postJson('/api/appointments', [
            'provider_id' => $this->provider->id,
            'starts_at' => '2026-08-05T07:00:00Z',
        ])
        ->assertForbidden();
});
