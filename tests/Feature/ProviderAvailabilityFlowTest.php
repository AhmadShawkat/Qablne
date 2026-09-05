<?php

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Category;
use App\Models\Country;
use App\Models\Provider;
use App\Models\ProviderApplication;
use App\Models\ProviderAvailability;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-08-03 12:00:00', 'UTC'));

    $country = Country::query()->create([
        'name' => 'Palestine',
        'iso_code' => 'PS',
        'dial_code' => '+970',
    ]);
    $category = Category::factory()->create();

    $this->regularUser = User::factory()->create(['role' => UserRole::User]);
    $this->onboardingPayload = [
        'country_id' => $country->id,
        'category_ids' => [$category->id],
        'headline' => 'Backend interview provider',
        'biography' => 'Experienced backend interviewer.',
        'hour_price' => 100,
        'currency' => 'USD',
        'phone_number' => '0599999999',
        'timezone' => 'Asia/Hebron',
        'years_experience' => 5,
        'is_active' => true,
    ];
});

afterEach(function () {
    CarbonImmutable::setTestNow();
});

function onboardProviderForAvailabilityFlow($test, array $overrides = []): array
{
    $test->actingAs($test->regularUser)
        ->postJson('/api/provider/applications', array_replace($test->onboardingPayload, $overrides))
        ->assertCreated();

    $application = ProviderApplication::query()
        ->where('user_id', $test->regularUser->id)
        ->firstOrFail();
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $test->actingAs($admin)
        ->putJson("/api/admin/provider-applications/{$application->id}/approve")
        ->assertOk();

    return [
        $test->regularUser->fresh(),
        Provider::query()->where('user_id', $test->regularUser->id)->firstOrFail(),
    ];
}

it('connects regular-user onboarding to own availability and public UTC slots', function () {
    [$providerUser, $provider] = onboardProviderForAvailabilityFlow($this);

    expect($providerUser->role)->toBe(UserRole::Provider)
        ->and($provider->user_id)->toBe($providerUser->id);

    $this->actingAs($providerUser)
        ->getJson('/api/provider/availability')
        ->assertOk()
        ->assertJsonCount(0, 'data');

    $this->actingAs($providerUser)
        ->postJson('/api/provider/availability', [
            'is_recurring' => true,
            'day_of_week' => 3,
            'start_time' => '10:00',
            'end_time' => '12:00',
        ])
        ->assertCreated()
        ->assertJsonPath('data.is_recurring', true)
        ->assertJsonPath('data.day_of_week', 3)
        ->assertJsonPath('data.specific_date', null)
        ->assertJsonPath('data.timezone', 'Asia/Hebron');

    $this->assertDatabaseHas('provider_availabilities', [
        'provider_id' => $provider->id,
        'is_recurring' => true,
        'day_of_week' => 3,
        'specific_date' => null,
        'start_time' => '10:00:00',
        'end_time' => '12:00:00',
    ]);

    $viewer = User::factory()->create(['role' => UserRole::User]);

    $this->actingAs($viewer)
        ->getJson("/api/providers/{$provider->id}/availability?from_date=2026-08-05&to_date=2026-08-05")
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.starts_at', '2026-08-05T07:00:00Z')
        ->assertJsonPath('data.0.ends_at', '2026-08-05T08:00:00Z')
        ->assertJsonPath('data.1.starts_at', '2026-08-05T08:00:00Z')
        ->assertJsonPath('data.1.ends_at', '2026-08-05T09:00:00Z');
});

it('creates and lists one-time availability in the onboarded provider timezone', function () {
    [$providerUser] = onboardProviderForAvailabilityFlow($this);

    $availabilityId = $this->actingAs($providerUser)
        ->postJson('/api/provider/availability', [
            'is_recurring' => false,
            'specific_date' => '2026-08-06',
            'start_time' => '14:00',
            'end_time' => '16:00',
        ])
        ->assertCreated()
        ->assertJsonPath('data.is_recurring', false)
        ->assertJsonPath('data.day_of_week', null)
        ->assertJsonPath('data.specific_date', '2026-08-06')
        ->assertJsonPath('data.timezone', 'Asia/Hebron')
        ->json('data.id');

    $this->actingAs($providerUser)
        ->getJson('/api/provider/availability')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $availabilityId)
        ->assertJsonPath('data.0.start_time', '14:00')
        ->assertJsonPath('data.0.end_time', '16:00');
});

it('validates recurring and one-time availability shapes in provider-local time', function () {
    [$providerUser] = onboardProviderForAvailabilityFlow($this);

    $this->actingAs($providerUser)
        ->postJson('/api/provider/availability', [
            'is_recurring' => true,
            'day_of_week' => 3,
            'specific_date' => '2026-08-05',
            'start_time' => '12:00',
            'end_time' => '11:00',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['specific_date', 'end_time']);

    $this->actingAs($providerUser)
        ->postJson('/api/provider/availability', [
            'is_recurring' => false,
            'day_of_week' => 3,
            'specific_date' => '2026-08-03',
            'start_time' => '10:00',
            'end_time' => '11:00',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['day_of_week', 'specific_date']);
});

it('allows adjacent rules and rejects overlapping rules', function () {
    [$providerUser, $provider] = onboardProviderForAvailabilityFlow($this);

    foreach ([['09:00', '10:00'], ['10:00', '11:00']] as [$start, $end]) {
        $this->actingAs($providerUser)
            ->postJson('/api/provider/availability', [
                'is_recurring' => true,
                'day_of_week' => 3,
                'start_time' => $start,
                'end_time' => $end,
            ])
            ->assertCreated();
    }

    $this->actingAs($providerUser)
        ->postJson('/api/provider/availability', [
            'is_recurring' => true,
            'day_of_week' => 3,
            'start_time' => '09:30',
            'end_time' => '10:30',
        ])
        ->assertConflict()
        ->assertJsonPath('success', false)
        ->assertJsonPath('errors', null);

    expect(ProviderAvailability::query()->where('provider_id', $provider->id)->count())->toBe(2);
});

it('keeps availability management provider-only and protects deletion ownership', function () {
    [$providerUser, $provider] = onboardProviderForAvailabilityFlow($this);
    $availability = ProviderAvailability::factory()->create(['provider_id' => $provider->id]);
    $regularUser = User::factory()->create(['role' => UserRole::User]);
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $validPayload = [
        'is_recurring' => false,
        'specific_date' => '2026-08-06',
        'start_time' => '10:00',
        'end_time' => '11:00',
    ];

    $this->actingAs($regularUser)
        ->postJson('/api/provider/availability', $validPayload)
        ->assertForbidden();

    $this->actingAs($admin)
        ->postJson('/api/provider/availability', $validPayload)
        ->assertForbidden();

    $this->actingAs($admin)
        ->deleteJson("/api/provider/availability/{$availability->id}")
        ->assertForbidden();

    $this->actingAs($providerUser)
        ->deleteJson('/api/provider/availability/999999')
        ->assertNotFound();

    $this->assertDatabaseHas('provider_availabilities', ['id' => $availability->id]);
});

it('hides inactive availability from regular users and returns a conflict to its owner', function () {
    [$providerUser, $provider] = onboardProviderForAvailabilityFlow($this, ['is_active' => false]);
    ProviderAvailability::factory()->create([
        'provider_id' => $provider->id,
        'day_of_week' => 3,
        'start_time' => '10:00:00',
        'end_time' => '12:00:00',
    ]);
    $url = "/api/providers/{$provider->id}/availability?from_date=2026-08-05&to_date=2026-08-05";

    $this->actingAs(User::factory()->create(['role' => UserRole::User]))
        ->getJson($url)
        ->assertForbidden();

    $this->actingAs($providerUser)
        ->getJson($url)
        ->assertConflict();
});

it('blocks pending and confirmed appointments but releases terminal appointment slots', function () {
    [$providerUser, $provider] = onboardProviderForAvailabilityFlow($this);
    ProviderAvailability::factory()->create([
        'provider_id' => $provider->id,
        'day_of_week' => 3,
        'start_time' => '10:00:00',
        'end_time' => '15:00:00',
    ]);
    $student = User::factory()->create(['role' => UserRole::User]);
    $firstStart = CarbonImmutable::parse('2026-08-05 07:00:00', 'UTC');
    $statuses = [
        AppointmentStatus::Pending,
        AppointmentStatus::Confirmed,
        AppointmentStatus::Cancelled,
        AppointmentStatus::Completed,
        AppointmentStatus::NoShow,
    ];

    foreach ($statuses as $index => $status) {
        $startsAt = $firstStart->addHours($index);
        Appointment::factory()->for($provider)->for($student, 'student')->create([
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->addHour(),
            'status' => $status,
        ]);
    }

    $response = $this->actingAs($providerUser)
        ->getJson("/api/providers/{$provider->id}/availability?from_date=2026-08-05&to_date=2026-08-05")
        ->assertOk();

    expect(collect($response->json('data'))->pluck('starts_at')->all())->toBe([
        '2026-08-05T09:00:00Z',
        '2026-08-05T10:00:00Z',
        '2026-08-05T11:00:00Z',
    ]);
});
