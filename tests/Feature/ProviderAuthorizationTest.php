<?php

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Country;
use App\Models\Provider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->regularUser = User::factory()->create(['role' => UserRole::User]);
    $this->admin = User::factory()->create(['role' => UserRole::Admin]);
    $this->providerUser = User::factory()->create(['role' => UserRole::Provider]);
    $this->provider = Provider::factory()->create(['user_id' => $this->providerUser->id]);
});

function validProviderAuthorizationPayload(): array
{
    $country = Country::query()->create([
        'name' => fake()->unique()->country(),
        'iso_code' => fake()->unique()->lexify('??'),
        'dial_code' => '+970',
    ]);
    $category = Category::factory()->create();

    return [
        'country_id' => $country->id,
        'category_ids' => [$category->id],
        'headline' => 'Technical interview provider',
        'biography' => 'Experienced technical interviewer.',
        'hour_price' => 100,
        'currency' => 'USD',
        'phone_number' => fake()->unique()->numerify('#########'),
        'timezone' => 'Asia/Hebron',
        'years_experience' => 5,
    ];
}

it('allows regular users to detect missing provider onboarding', function () {
    $this->actingAs($this->regularUser)
        ->getJson('/api/provider/profile')
        ->assertNotFound();
});

it('allows providers to view their own provider profile', function () {
    $this->actingAs($this->providerUser)
        ->getJson('/api/provider/profile')
        ->assertOk()
        ->assertJsonPath('data.id', $this->provider->id);
});

it('forbids admins from the own provider profile endpoint', function () {
    $this->actingAs($this->admin)
        ->getJson('/api/provider/profile')
        ->assertForbidden();
});

it('requires authentication for the own provider profile endpoint', function () {
    $this->getJson('/api/provider/profile')->assertUnauthorized();
});

it('allows only regular users to pass provider onboarding authorization', function () {
    expect(Gate::forUser($this->regularUser)->allows('createOwn', Provider::class))->toBeTrue()
        ->and(Gate::forUser($this->providerUser)->allows('createOwn', Provider::class))->toBeFalse()
        ->and(Gate::forUser($this->admin)->allows('createOwn', Provider::class))->toBeFalse();
});

it('forbids providers and admins from the provider application endpoint', function (UserRole $role) {
    $user = $role === UserRole::Provider ? $this->providerUser : $this->admin;

    $this->actingAs($user)
        ->postJson('/api/provider/applications', validProviderAuthorizationPayload())
        ->assertForbidden();
})->with([
    'provider' => UserRole::Provider,
    'admin' => UserRole::Admin,
]);

it('forbids regular users and admins from updating an own provider profile', function (UserRole $role) {
    $user = $role === UserRole::User ? $this->regularUser : $this->admin;

    $this->actingAs($user)
        ->putJson('/api/provider/profile', validProviderAuthorizationPayload())
        ->assertForbidden();
})->with([
    'regular user' => UserRole::User,
    'admin' => UserRole::Admin,
]);

it('returns not found when a provider role has no provider profile', function () {
    $providerWithoutProfile = User::factory()->create(['role' => UserRole::Provider]);

    $this->actingAs($providerWithoutProfile)
        ->putJson('/api/provider/profile', validProviderAuthorizationPayload())
        ->assertNotFound();
});

it('returns not found when a provider without a profile lists own availability', function () {
    $providerWithoutProfile = User::factory()->create(['role' => UserRole::Provider]);

    $this->actingAs($providerWithoutProfile)
        ->getJson('/api/provider/availability')
        ->assertNotFound();
});

it('forbids regular users from provider availability management', function () {
    $this->actingAs($this->regularUser)
        ->getJson('/api/provider/availability')
        ->assertForbidden();
});
