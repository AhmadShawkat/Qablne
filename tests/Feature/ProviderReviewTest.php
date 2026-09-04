<?php

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Provider;
use App\Models\ProviderReview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/** A regular user who completed a session with the given provider. */
function studentWithCompletedSession(Provider $provider): User
{
    $student = User::factory()->create(['role' => UserRole::User]);

    Appointment::factory()->for($provider)->for($student, 'student')->create([
        'status' => AppointmentStatus::Completed,
    ]);

    return $student;
}

it('rejects an unauthenticated review request', function () {
    $provider = Provider::factory()->create();

    $this->postJson("/api/providers/{$provider->id}/reviews", ['rating' => 5])
        ->assertUnauthorized();
});

it('forbids a regular user who never had a completed session', function () {
    $provider = Provider::factory()->create();
    $stranger = User::factory()->create(['role' => UserRole::User]);

    $this->actingAs($stranger)
        ->postJson("/api/providers/{$provider->id}/reviews", ['rating' => 5])
        ->assertForbidden();

    $this->assertDatabaseCount('provider_reviews', 0);
});

it('forbids reviewing when the appointment is not completed', function () {
    $provider = Provider::factory()->create();
    $student = User::factory()->create(['role' => UserRole::User]);

    foreach ([AppointmentStatus::Pending, AppointmentStatus::Confirmed, AppointmentStatus::Cancelled] as $status) {
        Appointment::factory()->for($provider)->for($student, 'student')->create(['status' => $status]);
    }

    $this->actingAs($student)
        ->postJson("/api/providers/{$provider->id}/reviews", ['rating' => 4])
        ->assertForbidden();
});

it('forbids provider and admin roles from posting reviews', function () {
    $provider = Provider::factory()->create();
    $providerUser = $provider->user;
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    // Even if a completed appointment somehow references them, role gates it out.
    Appointment::factory()->for($provider)->for($admin, 'student')->create([
        'status' => AppointmentStatus::Completed,
    ]);

    $this->actingAs($providerUser)
        ->postJson("/api/providers/{$provider->id}/reviews", ['rating' => 5])
        ->assertForbidden();

    $this->actingAs($admin)
        ->postJson("/api/providers/{$provider->id}/reviews", ['rating' => 5])
        ->assertForbidden();
});

it('creates a review for a student with a completed session', function () {
    $provider = Provider::factory()->create();
    $student = studentWithCompletedSession($provider);

    $this->actingAs($student)
        ->postJson("/api/providers/{$provider->id}/reviews", [
            'rating' => 5,
            'comment' => 'Fantastic mock interview.',
        ])
        ->assertCreated()
        ->assertJsonPath('data.rating', 5)
        ->assertJsonPath('data.comment', 'Fantastic mock interview.')
        ->assertJsonPath('data.user.id', $student->id);

    $this->assertDatabaseHas('provider_reviews', [
        'provider_id' => $provider->id,
        'user_id' => $student->id,
        'rating' => 5,
        'comment' => 'Fantastic mock interview.',
    ]);
});

it('updates the existing review on a second post instead of duplicating', function () {
    $provider = Provider::factory()->create();
    $student = studentWithCompletedSession($provider);

    $this->actingAs($student)
        ->postJson("/api/providers/{$provider->id}/reviews", ['rating' => 3, 'comment' => 'Okay.'])
        ->assertCreated();

    $this->actingAs($student)
        ->postJson("/api/providers/{$provider->id}/reviews", ['rating' => 5, 'comment' => 'Improved a lot.'])
        ->assertOk()
        ->assertJsonPath('data.rating', 5)
        ->assertJsonPath('data.comment', 'Improved a lot.');

    $this->assertDatabaseCount('provider_reviews', 1);
    $this->assertDatabaseHas('provider_reviews', [
        'provider_id' => $provider->id,
        'user_id' => $student->id,
        'rating' => 5,
        'comment' => 'Improved a lot.',
    ]);
});

it('validates the rating and comment', function () {
    $provider = Provider::factory()->create();
    $student = studentWithCompletedSession($provider);

    $this->actingAs($student)
        ->postJson("/api/providers/{$provider->id}/reviews", ['rating' => 6])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('rating');

    $this->actingAs($student)
        ->postJson("/api/providers/{$provider->id}/reviews", [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('rating');

    $this->actingAs($student)
        ->postJson("/api/providers/{$provider->id}/reviews", [
            'rating' => 4,
            'comment' => str_repeat('a', 1001),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('comment');
});

it('accepts a review without a comment', function () {
    $provider = Provider::factory()->create();
    $student = studentWithCompletedSession($provider);

    $this->actingAs($student)
        ->postJson("/api/providers/{$provider->id}/reviews", ['rating' => 4])
        ->assertCreated()
        ->assertJsonPath('data.comment', null);
});

it('lists a provider reviews with reviewer identity', function () {
    $provider = Provider::factory()->create();
    $student = studentWithCompletedSession($provider);
    ProviderReview::factory()->create([
        'provider_id' => $provider->id,
        'user_id' => $student->id,
        'rating' => 5,
        'comment' => 'Great',
    ]);

    $viewer = User::factory()->create(['role' => UserRole::User]);

    $this->actingAs($viewer)
        ->getJson("/api/providers/{$provider->id}/reviews")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.rating', 5)
        ->assertJsonPath('data.0.comment', 'Great')
        ->assertJsonPath('data.0.user.id', $student->id)
        ->assertJsonPath('data.0.user.name', $student->name);
});

it('lets a student delete their own review but not another users', function () {
    $provider = Provider::factory()->create();
    $student = studentWithCompletedSession($provider);
    ProviderReview::factory()->create([
        'provider_id' => $provider->id,
        'user_id' => $student->id,
    ]);

    $other = User::factory()->create(['role' => UserRole::User]);

    // Someone with no review for this provider gets 404, and the row survives.
    $this->actingAs($other)
        ->deleteJson("/api/providers/{$provider->id}/reviews")
        ->assertNotFound();
    $this->assertDatabaseCount('provider_reviews', 1);

    $this->actingAs($student)
        ->deleteJson("/api/providers/{$provider->id}/reviews")
        ->assertOk()
        ->assertJsonPath('success', true);
    $this->assertDatabaseCount('provider_reviews', 0);
});

it('exposes average_rating and reviews_count in the provider list', function () {
    $provider = Provider::factory()->create();
    ProviderReview::factory()->create(['provider_id' => $provider->id, 'rating' => 4]);
    ProviderReview::factory()->create(['provider_id' => $provider->id, 'rating' => 5]);

    $unreviewed = Provider::factory()->create();

    $viewer = User::factory()->create(['role' => UserRole::User]);

    $rows = collect(
        $this->actingAs($viewer)
            ->getJson('/api/providers')
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'average_rating', 'reviews_count']]])
            ->json('data')
    )->keyBy('id');

    expect($rows[$provider->id]['average_rating'])->toBe(4.5)
        ->and($rows[$provider->id]['reviews_count'])->toBe(2)
        ->and($rows[$unreviewed->id]['average_rating'])->toBeNull()
        ->and($rows[$unreviewed->id]['reviews_count'])->toBe(0);
});

it('exposes average_rating on the provider profile show', function () {
    $provider = Provider::factory()->create();
    ProviderReview::factory()->create(['provider_id' => $provider->id, 'rating' => 4]);
    ProviderReview::factory()->create(['provider_id' => $provider->id, 'rating' => 3]);

    $viewer = User::factory()->create(['role' => UserRole::User]);

    $this->actingAs($viewer)
        ->getJson("/api/providers/{$provider->id}")
        ->assertOk()
        ->assertJsonPath('data.average_rating', 3.5)
        ->assertJsonPath('data.reviews_count', 2);
});

it('filters providers by a minimum average rating', function () {
    $highProvider = Provider::factory()->create();
    ProviderReview::factory()->create(['provider_id' => $highProvider->id, 'rating' => 5]);
    ProviderReview::factory()->create(['provider_id' => $highProvider->id, 'rating' => 4]); // avg 4.5

    $lowProvider = Provider::factory()->create();
    ProviderReview::factory()->create(['provider_id' => $lowProvider->id, 'rating' => 2]); // avg 2

    Provider::factory()->create(); // unreviewed → excluded by min_rating

    $viewer = User::factory()->create(['role' => UserRole::User]);

    $ids = collect(
        $this->actingAs($viewer)
            ->getJson('/api/providers?min_rating=4')
            ->assertOk()
            ->json('data')
    )->pluck('id')->all();

    expect($ids)->toBe([$highProvider->id]);
});

it('sorts providers by rating and allow-lists the rating sort field', function () {
    $mid = Provider::factory()->create();
    ProviderReview::factory()->create(['provider_id' => $mid->id, 'rating' => 3]);

    $top = Provider::factory()->create();
    ProviderReview::factory()->create(['provider_id' => $top->id, 'rating' => 5]);

    $low = Provider::factory()->create();
    ProviderReview::factory()->create(['provider_id' => $low->id, 'rating' => 1]);

    $viewer = User::factory()->create(['role' => UserRole::User]);

    $ids = collect(
        $this->actingAs($viewer)
            ->getJson('/api/providers?sort_by=rating&sort_dir=desc')
            ->assertOk()
            ->json('data')
    )->pluck('id')->all();

    // Highest average first.
    expect(array_slice($ids, 0, 3))->toBe([$top->id, $mid->id, $low->id]);
});

it('still rejects an unknown sort field', function () {
    $viewer = User::factory()->create(['role' => UserRole::User]);

    $this->actingAs($viewer)
        ->getJson('/api/providers?sort_by=email')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('sort_by');
});
