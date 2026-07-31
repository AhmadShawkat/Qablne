<?php

use App\Enums\UserRole;
use App\Models\Provider;
use App\Models\ProviderAvailability;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// php artisan test --filter=ProviderAvailabilityTest

// ----------------------------------------------------------------------------
// Index (list availabilities for a provider)
// ----------------------------------------------------------------------------
it('any authenticated user can list availabilities of a provider', function () {
    $provider = Provider::factory()->create();
    $date = CarbonImmutable::now($provider->timezone)->addDays(2);
    ProviderAvailability::factory()->create([
        'provider_id' => $provider->id,
        'day_of_week' => $date->dayOfWeek,
        'start_time' => '09:00:00',
        'end_time' => '12:00:00',
    ]);

    $student = User::factory()->create(['role' => UserRole::Student]);

    $this->actingAs($student)
        ->getJson("/api/providers/{$provider->id}/availability?from_date={$date->format('Y-m-d')}&to_date={$date->format('Y-m-d')}")
        ->assertOk()
        ->assertJsonCount(3, 'data');
});

it('unauthenticated user cannot list availabilities', function () {
    $provider = Provider::factory()->create();

    $this->getJson("/api/providers/{$provider->id}/availability")
        ->assertUnauthorized();
});

// ----------------------------------------------------------------------------
// Store (create availability)
// ----------------------------------------------------------------------------
it('provider can create their own availability slot', function () {
    $provider = Provider::factory()->create();
    $user = $provider->user;

    $payload = [
        'is_recurring' => true,
        'day_of_week' => 1,
        'start_time' => '09:00',
        'end_time' => '17:00',
    ];

    $this->actingAs($user)
        ->postJson('/api/provider/availability', $payload)
        ->assertCreated()
        ->assertJsonFragment(['day_of_week' => 1]);

    $this->assertDatabaseHas('provider_availabilities', [
        'provider_id' => $provider->id,
        'day_of_week' => 1,
        'start_time' => '09:00:00',
        'end_time' => '17:00:00',
    ]);
});

it('non-provider cannot create availability slot', function () {
    $student = User::factory()->create(['role' => UserRole::Student]);

    $payload = [
        'is_recurring' => false,
        'specific_date' => now()->addDay()->format('Y-m-d'),
        'start_time' => '10:00',
        'end_time' => '12:00',
    ];

    $this->actingAs($student)
        ->postJson('/api/provider/availability', $payload)
        ->assertForbidden();
});

it('validates required fields when creating availability', function () {
    $provider = Provider::factory()->create();
    $user = $provider->user;

    $this->actingAs($user)
        ->postJson('/api/provider/availability', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['start_time', 'end_time']);
});

// ----------------------------------------------------------------------------
// Destroy (delete availability)
// ----------------------------------------------------------------------------
it('provider can delete their own availability slot', function () {
    $availability = ProviderAvailability::factory()->create();
    $user = $availability->provider->user;

    $this->actingAs($user)
        ->deleteJson("/api/provider/availability/{$availability->id}")
        ->assertOk();

    $this->assertDatabaseMissing('provider_availabilities', [
        'id' => $availability->id,
    ]);
});

it('provider cannot delete another provider\'s availability slot', function () {
    $availability = ProviderAvailability::factory()->create();

    $otherProvider = Provider::factory()->create();
    $otherUser = $otherProvider->user;

    $this->actingAs($otherUser)
        ->deleteJson("/api/provider/availability/{$availability->id}")
        ->assertForbidden();
});

it('student cannot delete any availability slot', function () {
    $availability = ProviderAvailability::factory()->create();

    $student = User::factory()->create(['role' => UserRole::Student]);

    $this->actingAs($student)
        ->deleteJson("/api/provider/availability/{$availability->id}")
        ->assertForbidden();
});
