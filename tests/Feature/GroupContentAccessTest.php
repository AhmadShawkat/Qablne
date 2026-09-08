<?php

use App\Enums\UserRole;
use App\Models\Coach;
use App\Models\Contest;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\Sheet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->coach = User::factory()->create(['role' => UserRole::User]);
    Coach::factory()->create(['user_id' => $this->coach->id]);
    $this->admin = User::factory()->create(['role' => UserRole::Admin]);
    $this->member = User::factory()->create(['role' => UserRole::User]);
    $this->outsider = User::factory()->create(['role' => UserRole::User]);

    $this->group = Group::factory()->ownedBy($this->coach)->create();
    GroupMember::factory()->accepted()->create([
        'group_id' => $this->group->id,
        'user_id' => $this->member->id,
    ]);
});

function groupContestPayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Group Round',
        'starts_at' => now()->addDay()->toISOString(),
        'ends_at' => now()->addDay()->addHours(3)->toISOString(),
        'status' => 'published',
    ], $overrides);
}

it('lets a coach attach a contest to their own group on create', function () {
    $this->actingAs($this->coach)->postJson('/api/contests', groupContestPayload(['group_id' => $this->group->id]))
        ->assertCreated()
        ->assertJsonPath('data.group_id', $this->group->id);

    $this->assertDatabaseHas('contests', [
        'title' => 'Group Round',
        'group_id' => $this->group->id,
    ]);
});

it('forbids attaching a contest to a group the coach does not own', function () {
    $otherCoach = User::factory()->create(['role' => UserRole::User]);
    Coach::factory()->create(['user_id' => $otherCoach->id]);
    $otherGroup = Group::factory()->ownedBy($otherCoach)->create();

    $this->actingAs($this->coach)->postJson('/api/contests', groupContestPayload(['group_id' => $otherGroup->id]))
        ->assertForbidden();
});

it('lets an admin attach a contest to any group', function () {
    $this->actingAs($this->admin)->postJson('/api/contests', groupContestPayload(['group_id' => $this->group->id]))
        ->assertCreated();
});

it('rejects a non-existent group id', function () {
    $this->actingAs($this->coach)->postJson('/api/contests', groupContestPayload(['group_id' => 999999]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('group_id');
});

it('hides a group contest from non-members in the contest list', function () {
    $contest = Contest::factory()->ownedBy($this->coach)->create(['group_id' => $this->group->id]);

    $outsiderIds = collect(
        $this->actingAs($this->outsider)->getJson('/api/contests')->json('data')
    )->pluck('id')->all();
    expect($outsiderIds)->not->toContain($contest->id);

    $memberIds = collect(
        $this->actingAs($this->member)->getJson('/api/contests')->json('data')
    )->pluck('id')->all();
    expect($memberIds)->toContain($contest->id);
});

it('gates viewing a single group contest by membership', function () {
    $contest = Contest::factory()->ownedBy($this->coach)->create(['group_id' => $this->group->id]);

    $this->actingAs($this->outsider)->getJson("/api/contests/{$contest->id}")->assertForbidden();
    $this->actingAs($this->member)->getJson("/api/contests/{$contest->id}")->assertOk();
    $this->actingAs($this->coach)->getJson("/api/contests/{$contest->id}")->assertOk();
    $this->actingAs($this->admin)->getJson("/api/contests/{$contest->id}")->assertOk();
});

it('leaves standalone contests visible to everyone', function () {
    $standalone = Contest::factory()->create();

    $ids = collect(
        $this->actingAs($this->outsider)->getJson('/api/contests')->json('data')
    )->pluck('id')->all();

    expect($ids)->toContain($standalone->id);
    $this->actingAs($this->outsider)->getJson("/api/contests/{$standalone->id}")->assertOk();
});

it('hides a group sheet from non-members and gates the single view', function () {
    $sheet = Sheet::factory()->ownedBy($this->coach)->create(['group_id' => $this->group->id]);

    $outsiderIds = collect(
        $this->actingAs($this->outsider)->getJson('/api/sheets')->json('data')
    )->pluck('id')->all();
    expect($outsiderIds)->not->toContain($sheet->id);
    $this->actingAs($this->outsider)->getJson("/api/sheets/{$sheet->id}")->assertForbidden();

    $memberIds = collect(
        $this->actingAs($this->member)->getJson('/api/sheets')->json('data')
    )->pluck('id')->all();
    expect($memberIds)->toContain($sheet->id);
    $this->actingAs($this->member)->getJson("/api/sheets/{$sheet->id}")->assertOk();
});

it('lets the owner attach an existing sheet to their group via update', function () {
    $sheet = Sheet::factory()->ownedBy($this->coach)->create();

    $this->actingAs($this->coach)->putJson("/api/sheets/{$sheet->id}", ['group_id' => $this->group->id])
        ->assertOk()
        ->assertJsonPath('data.group_id', $this->group->id);
});

it('forbids attaching to an unowned group via update', function () {
    $otherCoach = User::factory()->create(['role' => UserRole::User]);
    Coach::factory()->create(['user_id' => $otherCoach->id]);
    $otherGroup = Group::factory()->ownedBy($otherCoach)->create();
    $sheet = Sheet::factory()->ownedBy($this->coach)->create();

    $this->actingAs($this->coach)->putJson("/api/sheets/{$sheet->id}", ['group_id' => $otherGroup->id])
        ->assertForbidden();
});

it('blocks deleting a group that still has attached content', function () {
    $contest = Contest::factory()->ownedBy($this->coach)->create(['group_id' => $this->group->id]);

    $this->actingAs($this->coach)->deleteJson("/api/groups/{$this->group->id}")
        ->assertStatus(409);

    // Detach, then deletion succeeds.
    $contest->update(['group_id' => null]);
    $this->actingAs($this->coach)->deleteJson("/api/groups/{$this->group->id}")->assertOk();
});
