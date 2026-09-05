<?php

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Country;
use App\Models\Provider;
use App\Models\ProviderApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->marketplaceCountry = Country::query()->create([
        'name' => 'Palestine',
        'iso_code' => 'PS',
        'dial_code' => '+970',
    ]);
    $this->marketplaceCategory = Category::factory()->create([
        'name' => 'Backend Engineering',
    ]);
    $this->marketplaceViewer = User::factory()->create(['role' => UserRole::User]);
});

function onboardProviderForMarketplaceFlow(
    $test,
    string $name,
    string $phoneNumber,
    array $overrides = []
): Provider {
    $user = User::factory()->create([
        'name' => $name,
        'role' => UserRole::User,
    ]);
    $user->profile()->create([
        'photo_path' => 'profiles/'.strtolower(str_replace(' ', '-', $name)).'.jpg',
    ]);

    $payload = array_replace([
        'country_id' => $test->marketplaceCountry->id,
        'category_ids' => [$test->marketplaceCategory->id],
        'headline' => $name.' interview provider',
        'biography' => $name.' private biography',
        'hour_price' => 75,
        'currency' => 'USD',
        'phone_number' => $phoneNumber,
        'timezone' => 'Asia/Hebron',
        'years_experience' => 7,
    ], $overrides);

    // Becoming a provider now goes through application + admin approval.
    $test->actingAs($user)
        ->postJson('/api/provider/applications', $payload)
        ->assertCreated();

    $application = ProviderApplication::query()->where('user_id', $user->id)->firstOrFail();
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $test->actingAs($admin)
        ->putJson("/api/admin/provider-applications/{$application->id}/approve")
        ->assertOk();

    return Provider::query()->where('user_id', $user->id)->firstOrFail();
}

it('publishes a newly onboarded active provider with the exact marketplace summary contract', function () {
    $provider = onboardProviderForMarketplaceFlow(
        $this,
        'Ada Lovelace',
        '0599000001'
    );

    expect($provider->is_active)->toBeTrue();

    $response = $this->actingAs($this->marketplaceViewer)
        ->getJson('/api/providers')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $provider->id)
        ->assertJsonPath('data.0.user.name', 'Ada Lovelace')
        ->assertJsonPath('data.0.photo_path', 'profiles/ada-lovelace.jpg')
        ->assertJsonPath('data.0.country.id', $this->marketplaceCountry->id)
        ->assertJsonPath('data.0.categories.0.id', $this->marketplaceCategory->id)
        ->assertJsonPath('data.0.hour_price', 75)
        ->assertJsonPath('data.0.currency', 'USD')
        ->assertJsonPath('data.0.timezone', 'Asia/Hebron')
        ->assertJsonPath('data.0.is_active', true)
        ->assertJsonMissingPath('data.0.phone_number')
        ->assertJsonMissingPath('data.0.biography')
        ->assertJsonMissingPath('data.0.linkedin_url')
        ->assertJsonMissingPath('data.0.github_url')
        ->assertJsonMissingPath('data.0.country.dial_code')
        ->assertJsonMissingPath('data.0.categories.0.pivot')
        ->assertJsonStructure([
            'meta' => [
                'current_page',
                'per_page',
                'total',
                'last_page',
                'from',
                'to',
            ],
        ]);

    expect(array_keys($response->json('data.0')))->toBe([
        'id',
        'user',
        'headline',
        'photo_path',
        'country',
        'categories',
        'hour_price',
        'currency',
        'years_experience',
        'timezone',
        'is_active',
        'average_rating',
        'reviews_count',
    ])->and(array_keys($response->json('data.0.user')))->toBe(['id', 'name']);
});

it('excludes an inactive provider created through onboarding from every marketplace list', function () {
    $active = onboardProviderForMarketplaceFlow(
        $this,
        'Active Provider',
        '0599000002'
    );
    $inactive = onboardProviderForMarketplaceFlow(
        $this,
        'Inactive Provider',
        '0599000003',
        ['is_active' => false]
    );

    expect($inactive->is_active)->toBeFalse();

    foreach ([
        $this->marketplaceViewer,
        $inactive->user,
        User::factory()->create(['role' => UserRole::Admin]),
    ] as $viewer) {
        $this->actingAs($viewer)
            ->getJson('/api/providers')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $active->id);
    }
});

it('filters a newly onboarded provider by authoritative marketplace fields and trimmed name', function () {
    $match = onboardProviderForMarketplaceFlow(
        $this,
        'Grace Hopper',
        '0599000004',
        ['hour_price' => 90]
    );
    onboardProviderForMarketplaceFlow(
        $this,
        'Different Provider',
        '0599000005',
        ['hour_price' => 150]
    );

    $query = http_build_query([
        'category_id' => $this->marketplaceCategory->id,
        'country_id' => $this->marketplaceCountry->id,
        'min_price' => 80,
        'max_price' => 100,
        'search' => ' Grace ',
    ]);

    $this->actingAs($this->marketplaceViewer)
        ->getJson('/api/providers?'.$query)
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $match->id)
        ->assertJsonPath('meta.total', 1);
});

it('uses provider id as a stable secondary order across marketplace pages', function () {
    $providers = collect([
        onboardProviderForMarketplaceFlow($this, 'Provider One', '0599000006'),
        onboardProviderForMarketplaceFlow($this, 'Provider Two', '0599000007'),
        onboardProviderForMarketplaceFlow($this, 'Provider Three', '0599000008'),
    ]);
    $expectedIds = $providers->pluck('id')->sort()->values()->all();

    $firstPage = $this->actingAs($this->marketplaceViewer)
        ->getJson('/api/providers?sort_by=hour_price&sort_dir=asc&per_page=2&page=1')
        ->assertOk()
        ->assertJsonPath('meta.current_page', 1)
        ->assertJsonPath('meta.per_page', 2)
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.last_page', 2);

    $secondPage = $this->actingAs($this->marketplaceViewer)
        ->getJson('/api/providers?sort_by=hour_price&sort_dir=asc&per_page=2&page=2')
        ->assertOk()
        ->assertJsonPath('meta.current_page', 2);

    expect(collect($firstPage->json('data'))->pluck('id')->all())
        ->toBe(array_slice($expectedIds, 0, 2))
        ->and(collect($secondPage->json('data'))->pluck('id')->all())
        ->toBe(array_slice($expectedIds, 2));
});
