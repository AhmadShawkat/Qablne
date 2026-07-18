<?php

use App\Models\User;
use App\Models\Profile;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

//php artisan test --filter=ProfileTest

beforeEach(function () {
    $this->user = User::factory()->create(['role' => 'student']);
    $this->profile = Profile::factory()->create(['user_id' => $this->user->id]);

    $this->actingAs($this->user);
});

// ----------------------------------------------------------------------
// Authentication
// ----------------------------------------------------------------------

it('returns 401 when an unauthenticated user tries to view the profile', function () {
    auth()->logout();

    $this->getJson('/api/profiles')
        ->assertStatus(401);
});

it('returns 401 when an unauthenticated user tries to update the profile', function () {
    auth()->logout();

    $this->putJson('/api/profiles', [])
        ->assertStatus(401);
});

// ----------------------------------------------------------------------
// Show (GET /api/profile)
// ----------------------------------------------------------------------

it('shows the profile of the authenticated user', function () {
    $this->getJson('/api/profiles')
        ->assertStatus(200)
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'id',
                'user_id',
                'bio',
                'photo_path',
                'linkedin_url',
                'github_url',
                'created_at',
                'updated_at',
            ],
        ])
        ->assertJsonFragment([
            'id'      => $this->profile->id,
            'user_id' => $this->user->id,
        ]);
});

it('returns 404 when the authenticated user has no profile', function () {
    $this->profile->delete();

    $this->getJson('/api/profiles')
        ->assertStatus(404);
});

// ----------------------------------------------------------------------
// Update (PUT /api/profile)
// ----------------------------------------------------------------------

it('updates the profile of the authenticated user', function () {
    $payload = [
        'bio'          => 'Updated bio',
        'linkedin_url' => 'https://linkedin.com/in/update',
        'github_url'   => null,
    ];

    $this->putJson('/api/profiles', $payload)
        ->assertStatus(200)
        ->assertJsonFragment([
            'bio' => 'Updated bio',
        ]);

    $this->assertDatabaseHas('profiles', [
        'id'           => $this->profile->id,
        'bio'          => 'Updated bio',
        'linkedin_url' => 'https://linkedin.com/in/update',
        'github_url'   => null,
    ]);
});

it('returns 404 when trying to update a non‑existent profile', function () {
    $this->profile->delete();

    $this->putJson('/api/profiles', ['bio' => 'test'])
        ->assertStatus(404);
});

// ----------------------------------------------------------------------
// Validation
// ----------------------------------------------------------------------

it('fails validation when linkedin_url is not a valid URL', function () {
    $this->putJson('/api/profiles', [
        'linkedin_url' => 'not-a-url',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('linkedin_url');
});

it('passes validation when all fields are omitted (all optional)', function () {
    $this->putJson('/api/profiles', [])
        ->assertStatus(200);
});

it('updates the photo_path of the authenticated user', function () {
    $payload = [
        'photo_path' => 'profiles/photos/new-avatar.jpg',
    ];

    $this->putJson('/api/profiles', $payload)
        ->assertStatus(200)
        ->assertJsonFragment([
            'photo_path' => 'profiles/photos/new-avatar.jpg',
        ]);

    $this->assertDatabaseHas('profiles', [
        'id'         => $this->profile->id,
        'photo_path' => 'profiles/photos/new-avatar.jpg',
    ]);
});

it('ignores user_id if it is present in the update payload', function () {
    $otherUser = User::factory()->create(['role' => 'student']);

    $this->putJson('/api/profiles', [
        'bio'     => 'Trying to hijack',
        'user_id' => $otherUser->id,
    ])->assertStatus(200);

    $this->assertDatabaseHas('profiles', [
        'id'      => $this->profile->id,
        'user_id' => $this->user->id, // unchanged — not the injected id
        'bio'     => 'Trying to hijack',
    ]);

    $this->assertDatabaseMissing('profiles', [
        'id'      => $this->profile->id,
        'user_id' => $otherUser->id,
    ]);
});

// ----------------------------------------------------------------------
// Validation — additional coverage
// ----------------------------------------------------------------------

it('fails validation when photo_path is not a string', function () {
    $this->putJson('/api/profiles', [
        'photo_path' => ['not', 'a', 'string'],
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('photo_path');
});

it('fails validation when photo_path exceeds 500 characters', function () {
    $this->putJson('/api/profiles', [
        'photo_path' => str_repeat('a', 501),
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('photo_path');
});

it('fails validation when bio exceeds 500 characters', function () {
    $this->putJson('/api/profiles', [
        'bio' => str_repeat('a', 501),
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('bio');
});

it('fails validation when linkedin_url exceeds 500 characters', function () {
    $longUrl = 'https://linkedin.com/in/' . str_repeat('a', 490);

    $this->putJson('/api/profiles', [
        'linkedin_url' => $longUrl,
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('linkedin_url');
});
