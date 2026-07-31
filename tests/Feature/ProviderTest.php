<?php

use App\Models\Category;
use App\Models\Country;
use App\Models\Provider;
use App\Models\ProviderAvailability;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin']);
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
    $user = $this->providerUser;
    $provider = $user->provider;
    $country = Country::query()->create([
        'name' => 'Palestine',
        'iso_code' => 'PS',
        'dial_code' => '+970',
    ]);
    $category = Category::factory()->create();

    $data = [
        'country_id' => $country->id,
        'category_ids' => [$category->id],
        'headline' => 'Backend interview mentor',
        'biography' => 'Ten years helping engineers prepare.',
        'hour_price' => 150,
        'currency' => 'EUR',
        'phone_number' => '555123456',
        'timezone' => 'Asia/Hebron',
        'years_experience' => 10,
    ];

    $response = $this->actingAs($user)->putJson('/api/provider/profile', $data);

    $response->assertOk()
        ->assertJsonPath('data.hour_price', 150)
        ->assertJsonPath('data.timezone', 'Asia/Hebron')
        ->assertJsonPath('data.categories.0.id', $category->id);

    $this->assertDatabaseHas('providers', [
        'id' => $provider->id,
        'hour_price' => 150,
        'currency' => 'EUR',
        'phone_number' => '555123456',
        'timezone' => 'Asia/Hebron',
    ]);
});

it('student cannot update provider profile', function () {
    $country = Country::query()->create([
        'name' => 'Palestine',
        'iso_code' => 'PS',
        'dial_code' => '+970',
    ]);
    $category = Category::factory()->create();
    $data = [
        'country_id' => $country->id,
        'category_ids' => [$category->id],
        'hour_price' => 100,
        'currency' => 'USD',
        'phone_number' => '111',
        'timezone' => 'Asia/Hebron',
    ];

    $response = $this->actingAs($this->student)->putJson('/api/provider/profile', $data);

    $response->assertForbidden();
});

it('admin cannot update provider profile via self-service endpoint (no provider record)', function () {
    $country = Country::query()->create([
        'name' => 'Palestine',
        'iso_code' => 'PS',
        'dial_code' => '+970',
    ]);
    $category = Category::factory()->create();
    $data = [
        'country_id' => $country->id,
        'category_ids' => [$category->id],
        'hour_price' => 99,
        'currency' => 'USD',
        'phone_number' => '999',
        'timezone' => 'Asia/Hebron',
    ];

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
        'day_of_week' => 1, // Monday
        'start_time' => '09:00',
        'end_time' => '17:00',
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.is_recurring', true);

    $this->assertDatabaseHas('provider_availabilities', [
        'provider_id' => $user->provider->id,
        'day_of_week' => 1,
        'start_time' => '09:00:00',
        'end_time' => '17:00:00',
    ]);
});

it('provider can add a one-time availability slot', function () {
    $user = $this->providerUser;

    $response = $this->actingAs($user)->postJson('/api/provider/availability', [
        'is_recurring' => false,
        'specific_date' => '2027-06-15',
        'start_time' => '10:00',
        'end_time' => '12:00',
    ]);

    $response->assertCreated();

    $this->assertDatabaseHas('provider_availabilities', [
        'provider_id' => $user->provider->id,
        'specific_date' => '2027-06-15',
    ]);
});

it('student cannot add availability slot', function () {
    $response = $this->actingAs($this->student)->postJson('/api/provider/availability', [
        'is_recurring' => true,
        'day_of_week' => 1,
        'start_time' => '09:00',
        'end_time' => '17:00',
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
    $date = CarbonImmutable::now('UTC')->addDays(2)->format('Y-m-d');
    ProviderAvailability::factory()->oneTime()->create([
        'provider_id' => $provider->id,
        'specific_date' => $date,
        'start_time' => '10:00:00',
        'end_time' => '12:00:00',
    ]);

    $response = $this->actingAs($this->student)->getJson("/api/providers/{$provider->id}/availability?from_date={$date}&to_date={$date}");

    $response->assertOk()
        ->assertJsonCount(2, 'data');
});

it('unauthenticated user cannot view provider availability', function () {
    $provider = Provider::factory()->create();

    $response = $this->getJson("/api/providers/{$provider->id}/availability");
    $response->assertUnauthorized();
});
