<?php

use App\Models\Profile;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

afterEach(fn () => Carbon::setTestNow());

it('registers a user with a unique name handle and leaves name_changed_at null', function () {
    // Registration regenerates the session; bind one (the established pattern in
    // AuthRegistrationRoleTest) so the service can run outside a stateful request.
    request()->setLaravelSession(app('session')->driver());

    $user = app(AuthService::class)->register([
        'name' => 'sam_coach',
        'email' => 'sam@example.com',
        'password' => 'Password1',
    ]);

    expect($user->name)->toBe('sam_coach')
        ->and($user->name_changed_at)->toBeNull();
    $this->assertDatabaseHas('users', ['email' => 'sam@example.com', 'name' => 'sam_coach']);
});

it('rejects registration with a missing, malformed, or duplicate (case-insensitive) name', function () {
    User::factory()->create(['name' => 'taken_handle']);

    // Malformed (spaces/punctuation) and too short.
    $this->postJson('/api/auth/register', [
        'name' => 'bad handle!', 'email' => 'a@example.com',
        'password' => 'Password1', 'password_confirmation' => 'Password1',
    ])->assertUnprocessable()->assertJsonValidationErrors('name');

    // Duplicate, differing only by case, is still rejected.
    $this->postJson('/api/auth/register', [
        'name' => 'Taken_Handle', 'email' => 'b@example.com',
        'password' => 'Password1', 'password_confirmation' => 'Password1',
    ])->assertUnprocessable()->assertJsonValidationErrors('name');
});

it('exposes the name on /api/auth/me and never a username field', function () {
    $user = User::factory()->create(['name' => 'handle123']);

    $this->actingAs($user)->getJson('/api/auth/me')
        ->assertOk()
        ->assertJsonPath('data.name', 'handle123')
        ->assertJsonMissingPath('data.username');
});

it('resolves a name handle to a public user stub and 404s for an unknown one', function () {
    $viewer = User::factory()->create();
    $target = User::factory()->create(['name' => 'findme']);

    $this->actingAs($viewer)->getJson('/api/users/by-name/findme')
        ->assertOk()
        ->assertJsonPath('data.id', $target->id)
        ->assertJsonPath('data.name', 'findme')
        ->assertJsonMissingPath('data.username');

    $this->actingAs($viewer)->getJson('/api/users/by-name/ghost')->assertNotFound();
});

it('lets a user change their name only inside the Jan 1–2 window', function () {
    Carbon::setTestNow(Carbon::create(2026, 1, 1, 12));
    $user = User::factory()->create(['name' => 'old_handle']);
    Profile::create(['user_id' => $user->id]);

    $this->actingAs($user)->putJson('/api/profiles', ['name' => 'new_handle'])->assertOk();

    $user->refresh();
    expect($user->name)->toBe('new_handle')
        ->and($user->name_changed_at)->not->toBeNull();
});

it('blocks a name change outside the Jan 1–2 window with a 409', function () {
    Carbon::setTestNow(Carbon::create(2026, 6, 15, 12));
    $user = User::factory()->create(['name' => 'summer_handle']);
    Profile::create(['user_id' => $user->id]);

    $this->actingAs($user)->putJson('/api/profiles', ['name' => 'nope_handle'])
        ->assertStatus(409);

    expect($user->fresh()->name)->toBe('summer_handle');
});

it('allows only one name change per year even within the window', function () {
    Carbon::setTestNow(Carbon::create(2026, 1, 1, 12));
    $user = User::factory()->create(['name' => 'first_handle']);
    Profile::create(['user_id' => $user->id]);

    $this->actingAs($user)->putJson('/api/profiles', ['name' => 'second_handle'])->assertOk();

    // Still Jan 2, same year — the yearly allowance is already spent.
    Carbon::setTestNow(Carbon::create(2026, 1, 2, 12));
    $this->actingAs($user)->putJson('/api/profiles', ['name' => 'third_handle'])
        ->assertStatus(409);

    expect($user->fresh()->name)->toBe('second_handle');
});

it('resets the yearly allowance the next January', function () {
    Carbon::setTestNow(Carbon::create(2026, 1, 1, 12));
    $user = User::factory()->create(['name' => 'y2026_handle']);
    Profile::create(['user_id' => $user->id]);

    $this->actingAs($user)->putJson('/api/profiles', ['name' => 'renamed_2026'])->assertOk();

    Carbon::setTestNow(Carbon::create(2027, 1, 1, 12));
    $this->actingAs($user)->putJson('/api/profiles', ['name' => 'renamed_2027'])->assertOk();

    expect($user->fresh()->name)->toBe('renamed_2027');
});

it('treats re-submitting the same name as a no-op even outside the window', function () {
    Carbon::setTestNow(Carbon::create(2026, 6, 15, 12));
    $user = User::factory()->create(['name' => 'stable_handle']);
    Profile::create(['user_id' => $user->id]);

    $this->actingAs($user)->putJson('/api/profiles', ['name' => 'stable_handle'])->assertOk();

    expect($user->fresh()->name_changed_at)->toBeNull();
});

it('rejects renaming to another user\'s name (case-insensitive)', function () {
    Carbon::setTestNow(Carbon::create(2026, 1, 1, 12));
    $user = User::factory()->create(['name' => 'mine_handle']);
    Profile::create(['user_id' => $user->id]);
    User::factory()->create(['name' => 'someone_else']);

    $this->actingAs($user)->putJson('/api/profiles', ['name' => 'Someone_Else'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');
});
