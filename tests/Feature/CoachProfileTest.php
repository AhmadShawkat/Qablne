<?php

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Coach;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('returns the caller\'s own coach profile', function () {
    $user = User::factory()->create(['role' => UserRole::User]);
    Coach::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)->getJson('/api/coach/profile')
        ->assertOk()
        ->assertJsonStructure([
            'success',
            'message',
            'data' => ['id', 'user' => ['id', 'name'], 'bio', 'codeforces_url', 'is_active'],
        ]);
});

it('returns 404 for a non-coach without a profile', function () {
    $user = User::factory()->create(['role' => UserRole::User]);

    $this->actingAs($user)->getJson('/api/coach/profile')->assertNotFound();
});

it('forbids an admin from fetching an own coach profile', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)->getJson('/api/coach/profile')->assertForbidden();
});

it('lets a coach update their own profile', function () {
    $user = User::factory()->create(['role' => UserRole::User]);
    $coach = Coach::factory()->create(['user_id' => $user->id]);
    $categories = Category::factory()->count(2)->create();

    $this->actingAs($user)->putJson('/api/coach/profile', [
        'bio' => 'Updated bio for the coach.',
        'category_ids' => $categories->pluck('id')->all(),
    ])->assertOk()
        ->assertJsonPath('data.bio', 'Updated bio for the coach.');

    expect($coach->fresh()->categories()->count())->toBe(2);
});

it('forbids a non-coach from updating a coach profile', function () {
    $user = User::factory()->create(['role' => UserRole::User]);

    $this->actingAs($user)->putJson('/api/coach/profile', ['bio' => 'x'])
        ->assertForbidden();
});
