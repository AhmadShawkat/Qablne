<?php

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Coach;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('reports isCoach false when the user has no coach profile', function () {
    $user = User::factory()->create(['role' => UserRole::User]);

    expect($user->isCoach())->toBeFalse()
        ->and($user->canAuthorQuestions())->toBeFalse();
});

it('reports isCoach true once a coach profile exists', function () {
    $user = User::factory()->create(['role' => UserRole::User]);
    Coach::factory()->create(['user_id' => $user->id]);

    expect($user->isCoach())->toBeTrue()
        ->and($user->canAuthorQuestions())->toBeTrue();
});

it('resolves isCoach from the loaded relation without another query', function () {
    $user = User::factory()->create(['role' => UserRole::User]);
    Coach::factory()->create(['user_id' => $user->id]);

    $user->load('coach');

    expect($user->relationLoaded('coach'))->toBeTrue()
        ->and($user->isCoach())->toBeTrue();
});

it('does not change the user role when a coach profile is created', function () {
    $user = User::factory()->create(['role' => UserRole::User]);
    Coach::factory()->create(['user_id' => $user->id]);

    expect($user->fresh()->role)->toBe(UserRole::User);
});

it('keeps a coach eligible as a regular user so provider onboarding still works', function () {
    $user = User::factory()->create(['role' => UserRole::User]);
    Coach::factory()->create(['user_id' => $user->id]);

    expect($user->isRegular())->toBeTrue()
        ->and($user->isCoach())->toBeTrue();
});

it('lets a provider also be a coach (provider-coach combination)', function () {
    $user = User::factory()->create(['role' => UserRole::Provider]);
    Coach::factory()->create(['user_id' => $user->id]);

    expect($user->isProvider())->toBeTrue()
        ->and($user->isCoach())->toBeTrue();
});

it('treats admins as able to author questions without a coach profile', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    expect($admin->isCoach())->toBeFalse()
        ->and($admin->canAuthorQuestions())->toBeTrue();
});

it('syncs expertise categories onto the coach profile', function () {
    $coach = Coach::factory()->create();
    $categories = Category::factory()->count(2)->create();

    $coach->categories()->sync($categories->pluck('id'));

    expect($coach->categories()->count())->toBe(2);
});

it('exposes the coach through the user relation', function () {
    $user = User::factory()->create(['role' => UserRole::User]);
    $coach = Coach::factory()->create(['user_id' => $user->id]);

    expect($user->coach->id)->toBe($coach->id);
});
