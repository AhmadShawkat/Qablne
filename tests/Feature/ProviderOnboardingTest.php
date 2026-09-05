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

/**
 * Becoming a provider is now application + admin approval (see
 * ProviderApplicationTest for the full flow). These tests cover the shared
 * onboarding validation at the application endpoint and the provider-creation
 * service invariants that approval relies on.
 */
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

it('validates duplicate phone numbers when applying', function () {
    $existingProvider = Provider::factory()->create(['phone_number' => '555123456']);
    $user = User::factory()->create(['role' => UserRole::User]);

    $this->actingAs($user)
        ->postJson('/api/provider/applications', validProviderOnboardingPayload([
            'phone_number' => $existingProvider->phone_number,
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['phone_number']);
});

it('validates country categories and timezone when applying', function () {
    $user = User::factory()->create(['role' => UserRole::User]);
    $category = Category::factory()->create();

    $this->actingAs($user)
        ->postJson('/api/provider/applications', validProviderOnboardingPayload([
            'country_id' => 999999,
            'category_ids' => [$category->id, $category->id],
            'timezone' => 'Not/A_Timezone',
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['country_id', 'category_ids.0', 'timezone']);
});

it('returns conflict when a soft-deleted provider profile belongs to the applicant', function () {
    $user = User::factory()->create(['role' => UserRole::User]);
    Provider::factory()->create(['user_id' => $user->id])->delete();

    $this->actingAs($user)
        ->postJson('/api/provider/applications', validProviderOnboardingPayload())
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
