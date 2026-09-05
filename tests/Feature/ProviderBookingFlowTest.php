<?php

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Category;
use App\Models\Country;
use App\Models\Provider;
use App\Models\ProviderApplication;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-08-03 12:00:00', 'UTC'));

    $this->bookingCountry = Country::query()->create([
        'name' => 'Palestine',
        'iso_code' => 'PS',
        'dial_code' => '+970',
    ]);
    $this->bookingCategory = Category::factory()->create([
        'name' => 'Technical Interviews',
    ]);
    $this->providerCandidate = User::factory()->create([
        'name' => 'Booking Flow Provider',
        'role' => UserRole::User,
    ]);
    $this->bookingUser = User::factory()->create([
        'name' => 'Booking User',
        'role' => UserRole::User,
    ]);
});

afterEach(function () {
    CarbonImmutable::setTestNow();
});

function prepareProviderBookingFlow($test): array
{
    $test->actingAs($test->providerCandidate)
        ->postJson('/api/provider/applications', [
            'country_id' => $test->bookingCountry->id,
            'category_ids' => [$test->bookingCategory->id],
            'headline' => 'Senior backend interview provider',
            'biography' => 'Experienced technical interviewer.',
            'hour_price' => 120,
            'currency' => 'USD',
            'phone_number' => '0599555555',
            'timezone' => 'Asia/Hebron',
            'years_experience' => 8,
        ])
        ->assertCreated();

    $application = ProviderApplication::query()
        ->where('user_id', $test->providerCandidate->id)
        ->firstOrFail();
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $test->actingAs($admin)
        ->putJson("/api/admin/provider-applications/{$application->id}/approve")
        ->assertOk();

    $providerUser = $test->providerCandidate->fresh();
    $provider = Provider::query()->where('user_id', $providerUser->id)->firstOrFail();

    $test->actingAs($providerUser)
        ->postJson('/api/provider/availability', [
            'is_recurring' => true,
            'day_of_week' => 3,
            'start_time' => '10:00',
            'end_time' => '12:00',
        ])
        ->assertCreated();

    $test->actingAs($test->bookingUser)
        ->getJson('/api/providers')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $provider->id);

    $slots = $test->actingAs($test->bookingUser)
        ->getJson("/api/providers/{$provider->id}/availability?from_date=2026-08-05&to_date=2026-08-05")
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->json('data');

    return [$providerUser, $provider, $slots];
}

it('completes onboarding through an exact returned slot and creates a pending booking request', function () {
    [$providerUser, $provider, $slots] = prepareProviderBookingFlow($this);
    $selectedSlot = $slots[0];

    $appointmentId = $this->actingAs($this->bookingUser)
        ->postJson('/api/appointments', [
            'provider_id' => $provider->id,
            'starts_at' => $selectedSlot['starts_at'],
            'notes' => 'Please focus on Laravel architecture.',
        ])
        ->assertCreated()
        ->assertJsonPath('data.provider.id', $provider->id)
        ->assertJsonPath('data.student.id', $this->bookingUser->id)
        ->assertJsonPath('data.starts_at', $selectedSlot['starts_at'])
        ->assertJsonPath('data.ends_at', $selectedSlot['ends_at'])
        ->assertJsonPath('data.provider_timezone', 'Asia/Hebron')
        ->assertJsonPath('data.status', AppointmentStatus::Pending->value)
        ->assertJsonPath('data.notes', 'Please focus on Laravel architecture.')
        ->assertJsonPath('data.price_at_booking', 120)
        ->assertJsonPath('data.currency', 'USD')
        ->json('data.id');

    $appointment = Appointment::query()->findOrFail($appointmentId);

    expect($appointment->provider_id)->toBe($provider->id)
        ->and($appointment->student_id)->toBe($this->bookingUser->id)
        ->and($appointment->status)->toBe(AppointmentStatus::Pending)
        ->and($appointment->starts_at->utc()->format('Y-m-d\TH:i:s\Z'))->toBe($selectedSlot['starts_at'])
        ->and($appointment->ends_at->utc()->format('Y-m-d\TH:i:s\Z'))->toBe($selectedSlot['ends_at']);

    $this->actingAs($providerUser)
        ->getJson('/api/appointments')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $appointmentId)
        ->assertJsonPath('data.0.status', AppointmentStatus::Pending->value);
});

it('keeps appointment creation regular-user-only after the provider role transition', function () {
    [$providerUser, $provider, $slots] = prepareProviderBookingFlow($this);

    expect($providerUser->role)->toBe(UserRole::Provider);

    $this->actingAs($providerUser)
        ->postJson('/api/appointments', [
            'provider_id' => $provider->id,
            'starts_at' => $slots[0]['starts_at'],
        ])
        ->assertForbidden();

    expect(Appointment::query()->count())->toBe(0);
});

it('rejects arbitrary or already booked slots and removes the pending slot from discovery', function () {
    [, $provider, $slots] = prepareProviderBookingFlow($this);

    $this->actingAs($this->bookingUser)
        ->postJson('/api/appointments', [
            'provider_id' => $provider->id,
            'starts_at' => '2026-08-05T07:30:00Z',
        ])
        ->assertConflict();

    $this->actingAs($this->bookingUser)
        ->postJson('/api/appointments', [
            'provider_id' => $provider->id,
            'starts_at' => $slots[0]['starts_at'],
        ])
        ->assertCreated();

    $secondBookingUser = User::factory()->create(['role' => UserRole::User]);

    $this->actingAs($secondBookingUser)
        ->postJson('/api/appointments', [
            'provider_id' => $provider->id,
            'starts_at' => $slots[0]['starts_at'],
        ])
        ->assertConflict()
        ->assertJsonPath('success', false)
        ->assertJsonPath('errors', null);

    $this->actingAs($secondBookingUser)
        ->getJson("/api/providers/{$provider->id}/availability?from_date=2026-08-05&to_date=2026-08-05")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.starts_at', $slots[1]['starts_at']);
});
