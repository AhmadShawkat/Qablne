<?php

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Provider;
use App\Models\ProviderAvailability;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

// php artisan test --filter=AppointmentTest
uses(RefreshDatabase::class);

beforeEach(function () {
    $this->student = User::factory()->create(['role' => UserRole::Student->value]);
    $this->providerUser = User::factory()->create(['role' => UserRole::Provider->value]);
    $this->provider = Provider::factory()->for($this->providerUser)->create(['hour_price' => 60, 'currency' => 'USD']);
    $this->anotherProvider = Provider::factory()->create();
});

it('allows a student to list their own appointments', function () {
    $appointment = Appointment::factory()->for($this->provider)->for($this->student, 'student')->create();

    $this->actingAs($this->student)
        ->getJson('/api/appointments')
        ->assertOk()
        ->assertJsonPath('data.0.id', $appointment->id);
});

it('allows a student to create an appointment', function () {
    $startsAt = CarbonImmutable::now('UTC')->addDays(3)->startOfDay()->setTime(10, 0);
    ProviderAvailability::factory()->create([
        'provider_id' => $this->provider->id,
        'day_of_week' => $startsAt->dayOfWeek,
        'start_time' => '10:00:00',
        'end_time' => '11:00:00',
    ]);

    $this->actingAs($this->student)
        ->postJson('/api/appointments', [
            'provider_id' => $this->provider->id,
            'starts_at' => $startsAt->format('Y-m-d\TH:i:s\Z'),
            'notes' => 'Need mock interview',
        ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.price_at_booking', 60);
});

it('allows a provider to confirm an appointment', function () {
    $appointment = Appointment::factory()->for($this->provider)->for($this->student, 'student')->create(['status' => 'pending']);

    $this->actingAs($this->providerUser)
        ->putJson("/api/appointments/{$appointment->id}/confirm", ['meeting_link' => 'https://zoom.us/j/123'])
        ->assertOk()
        ->assertJsonPath('data.status', 'confirmed');

    $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'status' => 'confirmed']);
});

it('does not allow a student to confirm an appointment', function () {
    $appointment = Appointment::factory()->for($this->provider)->for($this->student, 'student')->create(['status' => 'pending']);

    $this->actingAs($this->student)
        ->putJson("/api/appointments/{$appointment->id}/confirm", ['meeting_link' => 'https://zoom.us/j/123'])
        ->assertForbidden();
});

it('allows a student to cancel an appointment', function () {
    $appointment = Appointment::factory()->for($this->provider)->for($this->student, 'student')->create(['status' => 'pending']);

    $this->actingAs($this->student)
        ->putJson("/api/appointments/{$appointment->id}/cancel", ['cancellation_note' => 'not needed'])
        ->assertOk()
        ->assertJsonPath('data.status', 'cancelled');
});

it('allows a provider to complete an appointment', function () {
    $appointment = Appointment::factory()->for($this->provider)->for($this->student, 'student')->create(['status' => 'confirmed']);

    $this->actingAs($this->providerUser)
        ->putJson("/api/appointments/{$appointment->id}/complete")
        ->assertOk()
        ->assertJsonPath('data.status', 'completed');
});

it('does not allow a provider to complete a non-confirmed appointment', function () {
    $appointment = Appointment::factory()->for($this->provider)->for($this->student, 'student')->create(['status' => 'pending']);

    $this->actingAs($this->providerUser)
        ->putJson("/api/appointments/{$appointment->id}/complete")
        ->assertConflict();
});
