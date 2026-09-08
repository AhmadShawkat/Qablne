<?php

use App\Enums\UserRole;
use App\Models\Coach;
use App\Models\Contest;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->coach = User::factory()->create(['role' => UserRole::User]);
    Coach::factory()->create(['user_id' => $this->coach->id]);
    $this->member = User::factory()->create(['role' => UserRole::User]);
    $this->member2 = User::factory()->create(['role' => UserRole::User]);
    $this->pending = User::factory()->create(['role' => UserRole::User]);
    $this->outsider = User::factory()->create(['role' => UserRole::User]);

    $this->group = Group::factory()->ownedBy($this->coach)->create();
    GroupMember::factory()->accepted()->create(['group_id' => $this->group->id, 'user_id' => $this->member->id]);
    GroupMember::factory()->accepted()->create(['group_id' => $this->group->id, 'user_id' => $this->member2->id]);
    GroupMember::factory()->create(['group_id' => $this->group->id, 'user_id' => $this->pending->id]);
});

// ─── Virtual participation ──────────────────────────────────────────

it('forbids a non-member from starting a virtual run on a group contest', function () {
    $contest = Contest::factory()->ownedBy($this->coach)->create([
        'group_id' => $this->group->id,
        'allow_virtual' => true,
    ]);

    $this->actingAs($this->outsider)->postJson("/api/contests/{$contest->id}/virtual/start")
        ->assertForbidden();
});

it('forbids a pending member from starting a virtual run', function () {
    $contest = Contest::factory()->ownedBy($this->coach)->create([
        'group_id' => $this->group->id,
        'allow_virtual' => true,
    ]);

    $this->actingAs($this->pending)->postJson("/api/contests/{$contest->id}/virtual/start")
        ->assertForbidden();
});

it('lets an accepted member start a virtual run on a group contest', function () {
    $contest = Contest::factory()->ownedBy($this->coach)->create([
        'group_id' => $this->group->id,
        'allow_virtual' => true,
    ]);

    $this->actingAs($this->member)->postJson("/api/contests/{$contest->id}/virtual/start")
        ->assertOk();

    $this->assertDatabaseHas('contest_participants', [
        'contest_id' => $contest->id,
        'user_id' => $this->member->id,
    ]);
});

it('keeps virtual participation working on a standalone contest', function () {
    $contest = Contest::factory()->create(['allow_virtual' => true]);

    $this->actingAs($this->outsider)->postJson("/api/contests/{$contest->id}/virtual/start")
        ->assertOk();
});

// ─── Individual registration ────────────────────────────────────────

it('forbids a non-member from registering for a group contest', function () {
    $contest = Contest::factory()->ownedBy($this->coach)->create(['group_id' => $this->group->id]);

    $this->actingAs($this->outsider)->postJson("/api/contests/{$contest->id}/register")
        ->assertForbidden();
});

it('lets an accepted member register for a group contest', function () {
    $contest = Contest::factory()->ownedBy($this->coach)->create(['group_id' => $this->group->id]);

    $this->actingAs($this->member)->postJson("/api/contests/{$contest->id}/register")
        ->assertOk();

    $this->assertDatabaseHas('contest_participants', [
        'contest_id' => $contest->id,
        'user_id' => $this->member->id,
    ]);
});

// ─── Team registration ──────────────────────────────────────────────

it('forbids registering a team containing a non-member in a group contest', function () {
    $contest = Contest::factory()->ownedBy($this->coach)->teamBased()->create(['group_id' => $this->group->id]);

    $this->actingAs($this->member)->postJson("/api/contests/{$contest->id}/teams", [
        'name' => 'Alpha',
        'member_ids' => [$this->member->id, $this->outsider->id],
        'captain_id' => $this->member->id,
    ])->assertForbidden();
});

it('registers a team when every member is an accepted group member', function () {
    $contest = Contest::factory()->ownedBy($this->coach)->teamBased()->create(['group_id' => $this->group->id]);

    $this->actingAs($this->member)->postJson("/api/contests/{$contest->id}/teams", [
        'name' => 'Alpha',
        'member_ids' => [$this->member->id, $this->member2->id],
        'captain_id' => $this->member->id,
    ])->assertCreated();
});

// ─── Problem access after the contest ends ──────────────────────────

it('keeps ended group contest problems members-only', function () {
    $contest = Contest::factory()->ended()->ownedBy($this->coach)->create(['group_id' => $this->group->id]);

    $this->actingAs($this->member)->getJson("/api/contests/{$contest->id}/problems")->assertOk();
    $this->actingAs($this->outsider)->getJson("/api/contests/{$contest->id}/problems")->assertForbidden();
});

it('keeps ended standalone contest problems public', function () {
    $contest = Contest::factory()->ended()->create();

    $this->actingAs($this->outsider)->getJson("/api/contests/{$contest->id}/problems")->assertOk();
});
