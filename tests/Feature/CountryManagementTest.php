<?php

use App\Enums\UserRole;
use App\Models\Country;
use App\Models\Provider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => UserRole::Admin]);
    $this->student = User::factory()->create(['role' => UserRole::User]);
    $this->countryPayload = [
        'name' => 'Jordan',
        'iso_code' => 'JO',
        'dial_code' => '+962',
    ];
});

it('allows an admin to create a normalized country', function () {
    $response = $this->actingAs($this->admin)
        ->postJson('/api/countries', [
            'name' => ' Jordan ',
            'iso_code' => ' jo ',
            'dial_code' => ' +962 ',
        ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Jordan')
        ->assertJsonPath('data.iso_code', 'JO')
        ->assertJsonPath('data.dial_code', '+962')
        ->assertJsonMissingPath('data.created_at')
        ->assertJsonMissingPath('data.updated_at');

    $this->assertDatabaseHas('countries', [
        'id' => $response->json('data.id'),
        ...$this->countryPayload,
    ]);
});

it('allows an admin to update a country while retaining its unique values', function () {
    $country = Country::query()->create($this->countryPayload);

    $this->actingAs($this->admin)
        ->putJson("/api/countries/{$country->id}", [
            'name' => ' Hashemite Kingdom of Jordan ',
            'iso_code' => ' jo ',
            'dial_code' => ' +962 ',
        ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Hashemite Kingdom of Jordan')
        ->assertJsonPath('data.iso_code', 'JO');

    $this->assertDatabaseHas('countries', [
        'id' => $country->id,
        'name' => 'Hashemite Kingdom of Jordan',
        'iso_code' => 'JO',
        'dial_code' => '+962',
    ]);
});

it('allows an admin to delete a country and nulls provider references', function () {
    $country = Country::query()->create($this->countryPayload);
    $provider = Provider::factory()->create(['country_id' => $country->id]);

    $this->actingAs($this->admin)
        ->deleteJson("/api/countries/{$country->id}")
        ->assertOk()
        ->assertJsonPath('data', null);

    $this->assertDatabaseMissing('countries', ['id' => $country->id]);
    $this->assertDatabaseHas('providers', [
        'id' => $provider->id,
        'country_id' => null,
    ]);
});

it('forbids regular users from managing countries', function () {
    $country = Country::query()->create($this->countryPayload);

    $this->actingAs($this->student)
        ->postJson('/api/countries', [
            'name' => 'Lebanon',
            'iso_code' => 'LB',
            'dial_code' => '+961',
        ])
        ->assertForbidden();

    $this->actingAs($this->student)
        ->putJson("/api/countries/{$country->id}", $this->countryPayload)
        ->assertForbidden();

    $this->actingAs($this->student)
        ->deleteJson("/api/countries/{$country->id}")
        ->assertForbidden();
});

it('requires authentication for country management', function () {
    $country = Country::query()->create($this->countryPayload);

    $this->postJson('/api/countries', $this->countryPayload)
        ->assertUnauthorized();

    $this->putJson("/api/countries/{$country->id}", $this->countryPayload)
        ->assertUnauthorized();

    $this->deleteJson("/api/countries/{$country->id}")
        ->assertUnauthorized();
});

it('validates required fields formats and schema lengths', function () {
    $this->actingAs($this->admin)
        ->postJson('/api/countries', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'iso_code', 'dial_code']);

    $this->actingAs($this->admin)
        ->postJson('/api/countries', [
            'name' => str_repeat('a', 101),
            'iso_code' => '123',
            'dial_code' => '970',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'iso_code', 'dial_code']);
});

it('enforces unique country names and ISO codes', function () {
    Country::query()->create($this->countryPayload);

    $this->actingAs($this->admin)
        ->postJson('/api/countries', [
            'name' => 'Jordan',
            'iso_code' => 'XX',
            'dial_code' => '+1',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');

    $this->actingAs($this->admin)
        ->postJson('/api/countries', [
            'name' => 'Different country',
            'iso_code' => 'jo',
            'dial_code' => '+1',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('iso_code');
});

it('does not expose a single-country show endpoint', function () {
    $country = Country::query()->create($this->countryPayload);

    $this->actingAs($this->student)
        ->getJson("/api/countries/{$country->id}")
        ->assertMethodNotAllowed();
});
