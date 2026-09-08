<?php

use App\Enums\UserRole;
use App\Models\Coach;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->coach = User::factory()->create(['role' => UserRole::User]);
    Coach::factory()->create(['user_id' => $this->coach->id]);
    $this->group = Group::factory()->ownedBy($this->coach)->create(); // approval_required, no window
    $this->user = User::factory()->create(['role' => UserRole::User]);
});

it('files a pending request when approval is required', function () {
    $this->actingAs($this->user)->postJson("/api/groups/{$this->group->id}/join")
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonStructure(['data' => ['id', 'status', 'user', 'created_at']]);

    $this->assertDatabaseHas('group_members', [
        'group_id' => $this->group->id,
        'user_id' => $this->user->id,
        'status' => 'pending',
    ]);
});

it('auto-accepts when the group join policy is open', function () {
    $open = Group::factory()->open()->ownedBy($this->coach)->create();

    $this->actingAs($this->user)->postJson("/api/groups/{$open->id}/join")
        ->assertCreated()
        ->assertJsonPath('data.status', 'accepted');
});

it('rejects joining before the registration window opens', function () {
    $group = Group::factory()->ownedBy($this->coach)->create([
        'registration_opens_at' => now()->addDay(),
    ]);

    $this->actingAs($this->user)->postJson("/api/groups/{$group->id}/join")
        ->assertStatus(409);
});

it('rejects joining after the registration window closes', function () {
    $group = Group::factory()->ownedBy($this->coach)->create([
        'registration_closes_at' => now()->subDay(),
    ]);

    $this->actingAs($this->user)->postJson("/api/groups/{$group->id}/join")
        ->assertStatus(409);
});

it('allows joining inside the registration window', function () {
    $group = Group::factory()->ownedBy($this->coach)->create([
        'registration_opens_at' => now()->subDay(),
        'registration_closes_at' => now()->addDay(),
    ]);

    $this->actingAs($this->user)->postJson("/api/groups/{$group->id}/join")
        ->assertCreated();
});

it('forbids the owner from joining their own group', function () {
    $this->actingAs($this->coach)->postJson("/api/groups/{$this->group->id}/join")
        ->assertForbidden();
});

it('rejects a duplicate join while already accepted', function () {
    GroupMember::factory()->accepted()->create([
        'group_id' => $this->group->id,
        'user_id' => $this->user->id,
    ]);

    $this->actingAs($this->user)->postJson("/api/groups/{$this->group->id}/join")
        ->assertStatus(409);
});

it('rejects a duplicate join while already pending', function () {
    GroupMember::factory()->create([
        'group_id' => $this->group->id,
        'user_id' => $this->user->id,
    ]);

    $this->actingAs($this->user)->postJson("/api/groups/{$this->group->id}/join")
        ->assertStatus(409);
});

it('lets a previously rejected user request again', function () {
    GroupMember::factory()->rejected()->create([
        'group_id' => $this->group->id,
        'user_id' => $this->user->id,
        'reviewed_by' => $this->coach->id,
        'reviewed_at' => now(),
        'rejection_note' => 'Try later.',
    ]);

    $this->actingAs($this->user)->postJson("/api/groups/{$this->group->id}/join")
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending');

    $this->assertDatabaseHas('group_members', [
        'group_id' => $this->group->id,
        'user_id' => $this->user->id,
        'status' => 'pending',
        'reviewed_by' => null,
        'rejection_note' => null,
    ]);
});

it('lets the owner accept a pending member', function () {
    $member = GroupMember::factory()->create([
        'group_id' => $this->group->id,
        'user_id' => $this->user->id,
    ]);

    $this->actingAs($this->coach)
        ->putJson("/api/groups/{$this->group->id}/members/{$member->id}/accept")
        ->assertOk()
        ->assertJsonPath('data.status', 'accepted');

    $this->assertDatabaseHas('group_members', [
        'id' => $member->id,
        'status' => 'accepted',
        'reviewed_by' => $this->coach->id,
    ]);
});

it('does not accept an already-reviewed member', function () {
    $member = GroupMember::factory()->accepted()->create([
        'group_id' => $this->group->id,
        'user_id' => $this->user->id,
    ]);

    $this->actingAs($this->coach)
        ->putJson("/api/groups/{$this->group->id}/members/{$member->id}/accept")
        ->assertStatus(409);
});

it('lets the owner reject a pending member with a note', function () {
    $member = GroupMember::factory()->create([
        'group_id' => $this->group->id,
        'user_id' => $this->user->id,
    ]);

    $this->actingAs($this->coach)
        ->putJson("/api/groups/{$this->group->id}/members/{$member->id}/reject", ['note' => 'Not this time.'])
        ->assertOk()
        ->assertJsonPath('data.status', 'rejected')
        ->assertJsonPath('data.rejection_note', 'Not this time.');
});

it('forbids a non-owner from accepting members', function () {
    $member = GroupMember::factory()->create([
        'group_id' => $this->group->id,
        'user_id' => $this->user->id,
    ]);

    $this->actingAs($this->user)
        ->putJson("/api/groups/{$this->group->id}/members/{$member->id}/accept")
        ->assertForbidden();
});

it('returns 404 when the member belongs to a different group', function () {
    $otherGroup = Group::factory()->ownedBy($this->coach)->create();
    $member = GroupMember::factory()->create([
        'group_id' => $otherGroup->id,
        'user_id' => $this->user->id,
    ]);

    $this->actingAs($this->coach)
        ->putJson("/api/groups/{$this->group->id}/members/{$member->id}/accept")
        ->assertNotFound();
});

it('lets the owner list and filter members with pagination meta', function () {
    GroupMember::factory()->create(['group_id' => $this->group->id, 'user_id' => $this->user->id]);
    GroupMember::factory()->accepted()->create([
        'group_id' => $this->group->id,
        'user_id' => User::factory()->create()->id,
    ]);

    $this->actingAs($this->coach)->getJson("/api/groups/{$this->group->id}/members")
        ->assertOk()
        ->assertJsonStructure(['success', 'message', 'data', 'meta'])
        ->assertJsonCount(2, 'data');

    $this->actingAs($this->coach)->getJson("/api/groups/{$this->group->id}/members?status=pending")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.status', 'pending');
});

it('rejects an invalid member status filter with 422', function () {
    $this->actingAs($this->coach)->getJson("/api/groups/{$this->group->id}/members?status=bogus")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('status');
});
