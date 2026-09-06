<?php

use App\Enums\UserRole;
use App\Models\Coach;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('exposes capability flags on the current user for a regular account', function () {
    $user = User::factory()->create(['role' => UserRole::User]);

    $this->actingAs($user)->getJson('/api/auth/me')
        ->assertOk()
        ->assertJsonPath('data.is_admin', false)
        ->assertJsonPath('data.is_provider', false)
        ->assertJsonPath('data.is_coach', false);
});

it('reports is_coach true for a user with a coach profile (any role)', function () {
    $user = User::factory()->create(['role' => UserRole::Provider]);
    Coach::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)->getJson('/api/auth/me')
        ->assertOk()
        ->assertJsonPath('data.is_coach', true)
        ->assertJsonPath('data.is_provider', true); // provider-coach
});

it('reports is_admin true for an admin', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)->getJson('/api/auth/me')
        ->assertOk()
        ->assertJsonPath('data.is_admin', true);
});
