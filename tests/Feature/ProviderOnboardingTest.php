<?php

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Country;
use App\Models\Provider;
use App\Models\User;
use App\Services\ProviderService;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function validProviderOnboardingPayload(array $overrides = []): array
{
    $country = Country::query()->create([
        'name' => fake()->unique()->country(),
        'iso_code' => strtoupper(fake()->unique()->lexify('??')),
        'dial_code' => '+970',
    ]);
    $category = Category::factory()->create();

    return array_replace([
        'country_id' => $country->id,
        'category_ids' => [$category->id],
        'headline' => '  Technical interview provider  ',
        'biography' => 'Experienced technical interviewer.',
        'hour_price' => 100,
        'currency' => ' usd ',
        'phone_number' => fake()->unique()->numerify('#########'),
        'timezone' => ' Asia/Hebron ',
        'years_experience' => 5,
        'is_active' => true,
    ], $overrides);
}

it('atomically creates a complete provider profile and promotes the regular user', function () {
    $user = User::factory()->create(['role' => UserRole::User]);
    $user->profile()->create(['bio' => 'Old biography']);
    $payload = validProviderOnboardingPayload();

    $response = $this->actingAs($user)->postJson('/api/provider/profile', $payload);

    $response->assertCreated()
        ->assertJsonPath('data.user.id', $user->id)
        ->assertJsonPath('data.headline', 'Technical interview provider')
        ->assertJsonPath('data.biography', 'Experienced technical interviewer.')
        ->assertJsonPath('data.currency', 'USD')
        ->assertJsonPath('data.phone_number', $payload['phone_number'])
        ->assertJsonPath('data.country.dial_code', '+970')
        ->assertJsonPath('data.categories.0.id', $payload['category_ids'][0]);

    $provider = Provider::query()->where('user_id', $user->id)->firstOrFail();

    $this->assertDatabaseHas('providers', [
        'id' => $provider->id,
        'user_id' => $user->id,
        'country_id' => $payload['country_id'],
        'headline' => 'Technical interview provider',
        'hour_price' => 100,
        'currency' => 'USD',
        'phone_number' => $payload['phone_number'],
        'timezone' => 'Asia/Hebron',
        'years_experience' => 5,
        'is_active' => true,
    ]);
    $this->assertDatabaseHas('category_provider', [
        'provider_id' => $provider->id,
        'category_id' => $payload['category_ids'][0],
    ]);
    $this->assertDatabaseHas('profiles', [
        'user_id' => $user->id,
        'bio' => 'Experienced technical interviewer.',
    ]);
    expect($user->fresh()->role)->toBe(UserRole::Provider);
});

it('keeps private own-profile fields out of the public provider response', function () {
    $user = User::factory()->create(['role' => UserRole::User]);
    $payload = validProviderOnboardingPayload();

    $providerId = $this->actingAs($user)
        ->postJson('/api/provider/profile', $payload)
        ->assertCreated()
        ->json('data.id');

    $this->actingAs($user->fresh())
        ->getJson("/api/providers/{$providerId}")
        ->assertOk()
        ->assertJsonMissingPath('data.phone_number')
        ->assertJsonMissingPath('data.country.dial_code');
});

it('validates required onboarding fields', function () {
    $user = User::factory()->create(['role' => UserRole::User]);

    $this->actingAs($user)
        ->postJson('/api/provider/profile', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'country_id',
            'category_ids',
            'hour_price',
            'currency',
            'phone_number',
            'timezone',
        ]);

    expect($user->fresh()->role)->toBe(UserRole::User)
        ->and($user->provider()->exists())->toBeFalse();
});

it('validates duplicate phone numbers during onboarding', function () {
    $existingProvider = Provider::factory()->create(['phone_number' => '555123456']);
    $user = User::factory()->create(['role' => UserRole::User]);

    $this->actingAs($user)
        ->postJson('/api/provider/profile', validProviderOnboardingPayload([
            'phone_number' => $existingProvider->phone_number,
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['phone_number']);
});

it('validates country categories and timezone during onboarding', function () {
    $user = User::factory()->create(['role' => UserRole::User]);
    $category = Category::factory()->create();

    $this->actingAs($user)
        ->postJson('/api/provider/profile', validProviderOnboardingPayload([
            'country_id' => 999999,
            'category_ids' => [$category->id, $category->id],
            'timezone' => 'Not/A_Timezone',
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['country_id', 'category_ids.0', 'timezone']);
});

it('returns conflict for a stale regular user with an existing provider profile', function () {
    $user = User::factory()->create(['role' => UserRole::User]);
    Provider::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->postJson('/api/provider/profile', validProviderOnboardingPayload())
        ->assertConflict()
        ->assertJsonPath('success', false);

    expect($user->fresh()->role)->toBe(UserRole::User);
});

it('returns conflict when a soft-deleted provider profile belongs to the regular user', function () {
    $user = User::factory()->create(['role' => UserRole::User]);
    Provider::factory()->create(['user_id' => $user->id])->delete();

    $this->actingAs($user)
        ->postJson('/api/provider/profile', validProviderOnboardingPayload())
        ->assertConflict();

    expect($user->fresh()->role)->toBe(UserRole::User);
});

it('enforces one provider profile per user at the database level', function () {
    $user = User::factory()->create();
    Provider::factory()->create(['user_id' => $user->id]);

    expect(fn () => Provider::factory()->create(['user_id' => $user->id]))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('rolls back provider creation when a later onboarding operation fails', function () {
    $user = User::factory()->create(['role' => UserRole::User]);
    $payload = validProviderOnboardingPayload([
        'category_ids' => [999999],
    ]);

    expect(fn () => app(ProviderService::class)->createMarketplaceProfile($user, $payload))
        ->toThrow(QueryException::class);

    expect($user->fresh()->role)->toBe(UserRole::User)
        ->and(Provider::withTrashed()->where('user_id', $user->id)->exists())->toBeFalse();
});
