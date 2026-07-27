<?php

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Provider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

// php artisan test --filter=AppointmentTest
uses(RefreshDatabase::class);

beforeEach(function () {
    $this->student         = User::factory()->create(['role' => UserRole::Student->value]);
    $this->providerUser    = User::factory()->create(['role' => UserRole::Provider->value]);
    $this->provider         = Provider::factory()->for($this->providerUser)->create(['hour_price' => 60, 'currency' => 'USD']);
    $this->anotherProvider  = Provider::factory()->create();
});

it('allows a student to list their own appointments', function () {
    $appointment = Appointment::factory()->for($this->provider)->for($this->student, 'student')->create();

    $this->actingAs($this->student)
        ->getJson('/api/appointments')
        ->assertOk()
        ->assertJsonPath('data.0.id', $appointment->id);
});

it('allows a student to create an appointment', function () {
    $this->actingAs($this->student)
        ->postJson('/api/appointments', [
            'provider_id' => $this->provider->id,
            'date'        => now()->addDays(3)->format('Y-m-d'),
            'start_time'  => '10:00',
            'end_time'    => '11:00',
            'notes'       => 'Need mock interview',
        ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.price_at_booking', '60.00');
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
        ->assertStatus(500); // service throws RuntimeException on invalid transition
});
