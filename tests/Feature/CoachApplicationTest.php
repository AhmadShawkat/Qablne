<?php

use App\Enums\CoachApplicationStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Coach;
use App\Models\CoachApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create(['role' => UserRole::User]);
    $this->admin = User::factory()->create(['role' => UserRole::Admin]);
    $this->categories = Category::factory()->count(2)->create();
});

function coachApplicationPayload(array $categoryIds, array $overrides = []): array
{
    return array_merge([
        'motivation' => 'I have coached competitive programmers for five years and want to help here.',
        'bio' => 'ICPC regional finalist and long-time problem setter.',
        'codeforces_url' => 'https://codeforces.com/profile/tourist',
        'category_ids' => $categoryIds,
    ], $overrides);
}

it('lets a regular user submit a pending coach application', function () {
    $response = $this->actingAs($this->user)->postJson(
        '/api/coach/applications',
        coachApplicationPayload($this->categories->pluck('id')->all())
    );

    $response->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonStructure([
            'success',
            'message',
            'data' => ['id', 'status', 'motivation', 'bio', 'codeforces_url', 'category_ids', 'created_at'],
        ]);

    expect(CoachApplication::where('user_id', $this->user->id)->pending()->exists())->toBeTrue();
});

it('omits optional link keys when the coach did not provide them', function () {
    $response = $this->actingAs($this->user)->postJson('/api/coach/applications', [
        'motivation' => 'I have coached competitive programmers for five years and want to help here.',
        'category_ids' => $this->categories->pluck('id')->all(),
        'codeforces_url' => 'https://codeforces.com/profile/tourist',
        // leetcode_url and github_url intentionally omitted
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.codeforces_url', 'https://codeforces.com/profile/tourist')
        ->assertJsonMissingPath('data.leetcode_url')
        ->assertJsonMissingPath('data.github_url');
});

it('lets a provider also apply to become a coach', function () {
    $provider = User::factory()->create(['role' => UserRole::Provider]);

    $this->actingAs($provider)->postJson(
        '/api/coach/applications',
        coachApplicationPayload($this->categories->pluck('id')->all())
    )->assertCreated();
});

it('forbids an admin from applying to be a coach', function () {
    $this->actingAs($this->admin)->postJson(
        '/api/coach/applications',
        coachApplicationPayload($this->categories->pluck('id')->all())
    )->assertForbidden();
});

it('rejects a second pending application with 409', function () {
    CoachApplication::factory()->create([
        'user_id' => $this->user->id,
        'status' => CoachApplicationStatus::Pending,
    ]);

    $this->actingAs($this->user)->postJson(
        '/api/coach/applications',
        coachApplicationPayload($this->categories->pluck('id')->all())
    )->assertStatus(409);
});

it('forbids an existing coach from applying again (403 from the policy)', function () {
    Coach::factory()->create(['user_id' => $this->user->id]);

    $this->actingAs($this->user)->postJson(
        '/api/coach/applications',
        coachApplicationPayload($this->categories->pluck('id')->all())
    )->assertForbidden();
});

it('rejects re-application when a soft-deleted coach profile exists with 409', function () {
    $coach = Coach::factory()->create(['user_id' => $this->user->id]);
    $coach->delete();

    // isCoach() ignores trashed profiles, so the policy allows the request
    // through; the service then guards against the soft-deleted profile.
    $this->actingAs($this->user)->postJson(
        '/api/coach/applications',
        coachApplicationPayload($this->categories->pluck('id')->all())
    )->assertStatus(409);
});

it('validates the application payload', function () {
    $this->actingAs($this->user)->postJson('/api/coach/applications', [
        'motivation' => 'too short',
        'codeforces_url' => 'not-a-url',
        'category_ids' => [],
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['motivation', 'codeforces_url', 'category_ids']);
});

it('returns the caller\'s own latest application', function () {
    CoachApplication::factory()->create(['user_id' => $this->user->id]);

    $this->actingAs($this->user)->getJson('/api/coach/application')
        ->assertOk()
        ->assertJsonPath('data.status', 'pending');
});

it('returns 404 when the caller has no application', function () {
    $this->actingAs($this->user)->getJson('/api/coach/application')->assertNotFound();
});

it('lets an admin list and filter coach applications', function () {
    CoachApplication::factory()->count(2)->create();

    $this->actingAs($this->admin)->getJson('/api/admin/coach-applications')
        ->assertOk()
        ->assertJsonStructure(['success', 'message', 'data', 'meta']);
});

it('rejects an invalid status filter with 422', function () {
    $this->actingAs($this->admin)->getJson('/api/admin/coach-applications?status=bogus')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('status');
});

it('forbids a non-admin from listing coach applications', function () {
    $this->actingAs($this->user)->getJson('/api/admin/coach-applications')->assertForbidden();
});

it('forbids viewing another user\'s application through the admin route', function () {
    $application = CoachApplication::factory()->create();

    $this->actingAs($this->user)->getJson("/api/admin/coach-applications/{$application->id}")
        ->assertForbidden();
});

it('approves a pending application, creating a coach profile without changing the role', function () {
    $application = CoachApplication::factory()->create([
        'user_id' => $this->user->id,
        'category_ids' => $this->categories->pluck('id')->all(),
        'status' => CoachApplicationStatus::Pending,
    ]);

    $this->actingAs($this->admin)
        ->putJson("/api/admin/coach-applications/{$application->id}/approve")
        ->assertOk()
        ->assertJsonPath('data.status', 'approved');

    $coach = Coach::where('user_id', $this->user->id)->first();

    expect($coach)->not->toBeNull()
        ->and($coach->categories()->count())->toBe(2)
        ->and($this->user->fresh()->role)->toBe(UserRole::User)
        ->and($this->user->fresh()->isCoach())->toBeTrue();
});

it('does not approve an already-reviewed application', function () {
    $application = CoachApplication::factory()->create([
        'status' => CoachApplicationStatus::Approved,
    ]);

    $this->actingAs($this->admin)
        ->putJson("/api/admin/coach-applications/{$application->id}/approve")
        ->assertStatus(409);
});

it('rejects a pending application with a note', function () {
    $application = CoachApplication::factory()->create([
        'status' => CoachApplicationStatus::Pending,
    ]);

    $this->actingAs($this->admin)
        ->putJson("/api/admin/coach-applications/{$application->id}/reject", ['note' => 'Not enough detail.'])
        ->assertOk()
        ->assertJsonPath('data.status', 'rejected')
        ->assertJsonPath('data.rejection_note', 'Not enough detail.');

    expect(Coach::where('user_id', $application->user_id)->exists())->toBeFalse();
});

it('forbids a non-admin from approving applications', function () {
    $application = CoachApplication::factory()->create(['status' => CoachApplicationStatus::Pending]);

    $this->actingAs($this->user)
        ->putJson("/api/admin/coach-applications/{$application->id}/approve")
        ->assertForbidden();
});
