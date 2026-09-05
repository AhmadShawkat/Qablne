<?php

use App\Enums\ProviderApplicationStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Country;
use App\Models\Provider;
use App\Models\ProviderApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function applicationPayload(array $overrides = []): array
{
    $country = Country::query()->create([
        'name' => fake()->unique()->country(),
        'iso_code' => strtoupper(fake()->unique()->lexify('??')),
        'dial_code' => '+970',
    ]);
    $category = Category::factory()->create();

    return array_replace([
        'country_id' => $country->id,
        'category_ids' => [$category->id],
        'headline' => 'Technical interview provider',
        'biography' => 'Experienced technical interviewer.',
        'hour_price' => 100,
        'currency' => 'USD',
        'phone_number' => fake()->unique()->numerify('#########'),
        'timezone' => 'Asia/Hebron',
        'years_experience' => 5,
    ], $overrides);
}

it('rejects unauthenticated access to every application route', function () {
    $this->postJson('/api/provider/applications', [])->assertUnauthorized();
    $this->getJson('/api/provider/application')->assertUnauthorized();
    $this->getJson('/api/admin/provider-applications')->assertUnauthorized();
});

it('lets a regular user submit a pending application without becoming a provider', function () {
    $user = User::factory()->create(['role' => UserRole::User]);

    $this->actingAs($user)
        ->postJson('/api/provider/applications', applicationPayload())
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending');

    $this->assertDatabaseHas('provider_applications', [
        'user_id' => $user->id,
        'status' => 'pending',
    ]);
    expect($user->fresh()->role)->toBe(UserRole::User)
        ->and($user->provider()->exists())->toBeFalse();
});

it('forbids provider and admin roles from applying', function (UserRole $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)
        ->postJson('/api/provider/applications', applicationPayload())
        ->assertForbidden();
})->with([
    'provider' => UserRole::Provider,
    'admin' => UserRole::Admin,
]);

it('conflicts on a second application while one is still pending', function () {
    $user = User::factory()->create(['role' => UserRole::User]);
    ProviderApplication::factory()->create([
        'user_id' => $user->id,
        'status' => ProviderApplicationStatus::Pending,
    ]);

    $this->actingAs($user)
        ->postJson('/api/provider/applications', applicationPayload())
        ->assertConflict()
        ->assertJsonPath('success', false);

    $this->assertDatabaseCount('provider_applications', 1);
});

it('conflicts when the applicant already has a provider profile', function () {
    $user = User::factory()->create(['role' => UserRole::User]);
    Provider::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->postJson('/api/provider/applications', applicationPayload())
        ->assertConflict();
});

it('validates the application payload', function () {
    $user = User::factory()->create(['role' => UserRole::User]);

    $this->actingAs($user)
        ->postJson('/api/provider/applications', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['country_id', 'category_ids', 'hour_price', 'currency', 'phone_number', 'timezone']);

    $this->assertDatabaseCount('provider_applications', 0);
});

it('shows the applicant their own latest application and hides others', function () {
    $user = User::factory()->create(['role' => UserRole::User]);
    $application = ProviderApplication::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->getJson('/api/provider/application')
        ->assertOk()
        ->assertJsonPath('data.id', $application->id)
        ->assertJsonPath('data.status', 'pending');

    $other = User::factory()->create(['role' => UserRole::User]);
    $this->actingAs($other)
        ->getJson('/api/provider/application')
        ->assertNotFound();
});

it('lets an admin list applications and filter by status', function () {
    $pending = ProviderApplication::factory()->create(['status' => ProviderApplicationStatus::Pending]);
    ProviderApplication::factory()->create(['status' => ProviderApplicationStatus::Rejected]);
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)
        ->getJson('/api/admin/provider-applications?status=pending')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $pending->id);

    // Non-admin cannot list.
    $this->actingAs(User::factory()->create(['role' => UserRole::User]))
        ->getJson('/api/admin/provider-applications')
        ->assertForbidden();
});

it('promotes the applicant to a provider on admin approval', function () {
    $user = User::factory()->create(['role' => UserRole::User]);
    $providerId = null;

    $applicationId = $this->actingAs($user)
        ->postJson('/api/provider/applications', applicationPayload())
        ->assertCreated()
        ->json('data.id');

    $application = ProviderApplication::findOrFail($applicationId);
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)
        ->putJson("/api/admin/provider-applications/{$applicationId}/approve")
        ->assertOk();

    $user->refresh();
    expect($user->role)->toBe(UserRole::Provider)
        ->and($user->provider()->exists())->toBeTrue();

    $this->assertDatabaseHas('provider_applications', [
        'id' => $applicationId,
        'status' => 'approved',
        'reviewed_by' => $admin->id,
    ]);
    $this->assertDatabaseHas('profiles', [
        'user_id' => $user->id,
        'bio' => 'Experienced technical interviewer.',
    ]);
    expect($application->fresh()->reviewed_at)->not->toBeNull();

    // Re-approving a processed application conflicts.
    $this->actingAs($admin)
        ->putJson("/api/admin/provider-applications/{$applicationId}/approve")
        ->assertConflict();
});

it('rejects an application with a note and leaves the user a regular user', function () {
    $user = User::factory()->create(['role' => UserRole::User]);
    $application = ProviderApplication::factory()->create([
        'user_id' => $user->id,
        'status' => ProviderApplicationStatus::Pending,
    ]);
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)
        ->putJson("/api/admin/provider-applications/{$application->id}/reject", [
            'note' => 'Insufficient experience for now.',
        ])
        ->assertOk();

    $this->assertDatabaseHas('provider_applications', [
        'id' => $application->id,
        'status' => 'rejected',
        'rejection_note' => 'Insufficient experience for now.',
        'reviewed_by' => $admin->id,
    ]);
    expect($user->fresh()->role)->toBe(UserRole::User)
        ->and($user->provider()->exists())->toBeFalse();

    // The user may apply again after a rejection.
    $this->actingAs($user)
        ->postJson('/api/provider/applications', applicationPayload())
        ->assertCreated();
});

it('forbids non-admins from approving or rejecting', function () {
    $application = ProviderApplication::factory()->create(['status' => ProviderApplicationStatus::Pending]);
    $regular = User::factory()->create(['role' => UserRole::User]);

    $this->actingAs($regular)
        ->putJson("/api/admin/provider-applications/{$application->id}/approve")
        ->assertForbidden();
    $this->actingAs($regular)
        ->putJson("/api/admin/provider-applications/{$application->id}/reject")
        ->assertForbidden();
});

it('validates a too-long rejection note', function () {
    $application = ProviderApplication::factory()->create(['status' => ProviderApplicationStatus::Pending]);
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)
        ->putJson("/api/admin/provider-applications/{$application->id}/reject", [
            'note' => str_repeat('a', 501),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('note');
});
