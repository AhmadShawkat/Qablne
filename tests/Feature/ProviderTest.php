<?php

use App\Models\Provider;
use App\Models\ProviderAvailability;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin   = User::factory()->create(['role' => 'admin']);
    $this->student = User::factory()->create(['role' => 'student']);

    $this->providerUser = User::factory()->create(['role' => 'provider']);
    Provider::factory()->create(['user_id' => $this->providerUser->id]);
});

// ─── List providers (index) ────────────────────────────────────────
it('authenticated users can list providers', function () {
    Provider::factory()->count(3)->create();

    $response = $this->actingAs($this->student)->getJson('/api/providers');

    $response->assertOk()
             ->assertJsonStructure(['data' => ['*' => ['id']]]);
});

it('unauthenticated users cannot list providers', function () {
    $response = $this->getJson('/api/providers');
    $response->assertUnauthorized();
});

// ─── Show single provider ──────────────────────────────────────────
it('authenticated users can view a provider', function () {
    $provider = Provider::factory()->create();

    $response = $this->actingAs($this->student)->getJson("/api/providers/{$provider->id}");

    $response->assertOk()
             ->assertJsonPath('data.id', $provider->id);
});

it('unauthenticated users cannot view a provider', function () {
    $provider = Provider::factory()->create();

    $response = $this->getJson("/api/providers/{$provider->id}");
    $response->assertUnauthorized();
});

// ─── Update own provider profile ───────────────────────────────────
it('provider can update their own profile', function () {
    $user     = $this->providerUser;
    $provider = $user->provider;

    $data = [
        'hour_price'   => 150,
        'currency'     => 'EUR',
        'phone_number' => '555123456',
    ];

    $response = $this->actingAs($user)->putJson('/api/provider/profile', $data);

    $response->assertOk()
             ->assertJsonPath('data.hour_price', 150);

    $this->assertDatabaseHas('providers', [
        'id'           => $provider->id,
        'hour_price'   => 150,
        'currency'     => 'EUR',
        'phone_number' => '555123456',
    ]);
});

it('student cannot update provider profile', function () {
    $provider = Provider::factory()->create();

    $data = ['hour_price' => 100, 'currency' => 'USD', 'phone_number' => '111'];

    $response = $this->actingAs($this->student)->putJson('/api/provider/profile', $data);

    $response->assertForbidden();
});

it('admin cannot update provider profile via self-service endpoint (no provider record)', function () {
    $data = ['hour_price' => 99, 'currency' => 'USD', 'phone_number' => '999'];

    $response = $this->actingAs($this->admin)->putJson('/api/provider/profile', $data);

    $response->assertForbidden();
});

it('update provider profile validates required fields', function () {
    $user = $this->providerUser;

    $response = $this->actingAs($user)->putJson('/api/provider/profile', []);

    $response->assertStatus(422)
             ->assertJsonValidationErrors(['hour_price', 'currency', 'phone_number']);
});

// ─── Add availability slot ─────────────────────────────────────────
it('provider can add a recurring availability slot', function () {
    $user = $this->providerUser;

    $response = $this->actingAs($user)->postJson('/api/provider/availability', [
        'is_recurring' => true,
        'day_of_week'  => 1, // Monday
        'start_time'   => '09:00',
        'end_time'     => '17:00',
    ]);

    $response->assertCreated()
             ->assertJsonPath('data.is_recurring', true);

    $this->assertDatabaseHas('provider_availabilities', [
        'provider_id'  => $user->provider->id,
        'day_of_week'  => 1,
        'start_time'   => '09:00:00',
        'end_time'     => '17:00:00',
    ]);
});

it('provider can add a one-time availability slot', function () {
    $user = $this->providerUser;

    $response = $this->actingAs($user)->postJson('/api/provider/availability', [
        'is_recurring'  => false,
        'specific_date' => '2027-06-15',
        'start_time'    => '10:00',
        'end_time'      => '12:00',
    ]);

    $response->assertCreated();

    $this->assertDatabaseHas('provider_availabilities', [
        'provider_id'    => $user->provider->id,
        'specific_date'  => '2027-06-15',
    ]);
});

it('student cannot add availability slot', function () {
    $response = $this->actingAs($this->student)->postJson('/api/provider/availability', [
        'is_recurring' => true,
        'day_of_week'  => 1,
        'start_time'   => '09:00',
        'end_time'     => '17:00',
    ]);

    $response->assertForbidden();
});

it('add availability slot validates required fields', function () {
    $user = $this->providerUser;

    $response = $this->actingAs($user)->postJson('/api/provider/availability', []);

    $response->assertStatus(422)
             ->assertJsonValidationErrors(['start_time', 'end_time']);
});

// ─── Delete availability slot ──────────────────────────────────────
it('provider can delete own availability slot', function () {
    $user = $this->providerUser;
    $availability = ProviderAvailability::factory()->create([
        'provider_id' => $user->provider->id,
    ]);

    $response = $this->actingAs($user)->deleteJson("/api/provider/availability/{$availability->id}");

    $response->assertOk();

    $this->assertDatabaseMissing('provider_availabilities', ['id' => $availability->id]);
});

it('provider cannot delete another provider’s availability slot', function () {
    $userA = $this->providerUser;

    $anotherUser = User::factory()->create(['role' => 'provider']);
    Provider::factory()->create(['user_id' => $anotherUser->id]); // ← add this

    $availabilityB = ProviderAvailability::factory()->create([
        'provider_id' => $anotherUser->provider->id,
    ]);
    $response = $this->actingAs($userA)->deleteJson("/api/provider/availability/{$availabilityB->id}");

    $response->assertForbidden();

    $this->assertDatabaseHas('provider_availabilities', ['id' => $availabilityB->id]);
});

it('student cannot delete any availability slot', function () {
    $availability = ProviderAvailability::factory()->create();

    $response = $this->actingAs($this->student)->deleteJson("/api/provider/availability/{$availability->id}");

    $response->assertForbidden();
});

// ─── List provider availability (student view) ─────────────────────
it('any authenticated user can view a provider’s availability', function () {
    $provider = Provider::factory()->create();
    ProviderAvailability::factory()->count(2)->create(['provider_id' => $provider->id]);

    $response = $this->actingAs($this->student)->getJson("/api/providers/{$provider->id}/availability");

    $response->assertOk()
             ->assertJsonCount(2, 'data');
});

it('unauthenticated user cannot view provider availability', function () {
    $provider = Provider::factory()->create();

    $response = $this->getJson("/api/providers/{$provider->id}/availability");
    $response->assertUnauthorized();
});
