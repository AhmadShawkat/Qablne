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
    $this->group = Group::factory()->private()->ownedBy($this->coach)->create();
    $this->user = User::factory()->create(['role' => UserRole::User]);
});

it('files a pending request when a private group share link is used', function () {
    $this->actingAs($this->user)->postJson("/api/groups/join/{$this->group->invite_token}")
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.type', 'join_request')
        ->assertJsonStructure(['data' => ['id', 'status', 'type', 'user', 'created_at']]);

    $this->assertDatabaseHas('group_members', [
        'group_id' => $this->group->id,
        'user_id' => $this->user->id,
        'status' => 'pending',
    ]);
});

it('joins immediately when a public group share link is used', function () {
    $public = Group::factory()->ownedBy($this->coach)->create();

    $this->actingAs($this->user)->postJson("/api/groups/join/{$public->invite_token}")
        ->assertCreated()
        ->assertJsonPath('data.status', 'accepted');
});

it('rejects joining before the registration window opens', function () {
    $group = Group::factory()->ownedBy($this->coach)->create([
        'registration_opens_at' => now()->addDay(),
    ]);

    $this->actingAs($this->user)->postJson("/api/groups/join/{$group->invite_token}")
        ->assertStatus(409);
});

it('rejects joining after the registration window closes', function () {
    $group = Group::factory()->ownedBy($this->coach)->create([
        'registration_closes_at' => now()->subDay(),
    ]);

    $this->actingAs($this->user)->postJson("/api/groups/join/{$group->invite_token}")
        ->assertStatus(409);
});

it('allows joining inside the registration window', function () {
    $group = Group::factory()->ownedBy($this->coach)->create([
        'registration_opens_at' => now()->subDay(),
        'registration_closes_at' => now()->addDay(),
    ]);

    $this->actingAs($this->user)->postJson("/api/groups/join/{$group->invite_token}")
        ->assertCreated();
});

it('forbids the owner from using their own share link', function () {
    $this->actingAs($this->coach)->postJson("/api/groups/join/{$this->group->invite_token}")
        ->assertForbidden();
});

it('forbids an admin from joining through a share link because admins already manage groups', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)->postJson("/api/groups/join/{$this->group->invite_token}")
        ->assertForbidden();
});

it('rejects a duplicate join while already accepted', function () {
    GroupMember::factory()->accepted()->create([
        'group_id' => $this->group->id,
        'user_id' => $this->user->id,
    ]);

    $this->actingAs($this->user)->postJson("/api/groups/join/{$this->group->invite_token}")
        ->assertStatus(409);
});

it('rejects a duplicate join while already pending', function () {
    GroupMember::factory()->create([
        'group_id' => $this->group->id,
        'user_id' => $this->user->id,
    ]);

    $this->actingAs($this->user)->postJson("/api/groups/join/{$this->group->invite_token}")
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

    $this->actingAs($this->user)->postJson("/api/groups/join/{$this->group->invite_token}")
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

it('returns a stable share link only to the owner or an admin', function () {
    config(['app.frontend_url' => 'https://qablne.test']);

    $this->actingAs($this->coach)
        ->getJson("/api/groups/{$this->group->id}/invite-link")
        ->assertOk()
        ->assertJsonPath('data.url', "https://qablne.test/groups/join/{$this->group->invite_token}");

    $this->actingAs($this->user)
        ->getJson("/api/groups/{$this->group->id}/invite-link")
        ->assertForbidden();
});

it('returns 404 for an invalid share token', function () {
    $this->actingAs($this->user)->postJson('/api/groups/join/not-a-real-token')->assertNotFound();
});

it('adds a name invitee immediately to a public group', function () {
    $public = Group::factory()->ownedBy($this->coach)->create();
    $this->user->update(['name' => 'public_member']);

    $this->actingAs($this->coach)
        ->postJson("/api/groups/{$public->id}/invitations", ['name' => 'public_member'])
        ->assertCreated()
        ->assertJsonPath('data.status', 'accepted')
        ->assertJsonPath('data.type', 'invitation')
        ->assertJsonPath('data.user.name', 'public_member');

    $this->assertDatabaseHas('group_members', [
        'group_id' => $public->id,
        'user_id' => $this->user->id,
        'status' => 'accepted',
        'type' => 'invitation',
        'invited_by' => $this->coach->id,
    ]);
});

it('requires a private-group name invitee to accept before joining', function () {
    $this->user->update(['name' => 'private_member']);

    $response = $this->actingAs($this->coach)
        ->postJson("/api/groups/{$this->group->id}/invitations", ['name' => 'private_member'])
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.type', 'invitation');

    $invitationId = $response->json('data.id');
    $otherUser = User::factory()->create();
    GroupMember::factory()->invitation($this->coach)->create([
        'group_id' => $this->group->id,
        'user_id' => $otherUser->id,
    ]);

    $this->actingAs($this->user)->getJson('/api/group-invitations')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $invitationId)
        ->assertJsonPath('data.0.group.id', $this->group->id);

    $this->actingAs($this->user)->getJson('/api/group-invitations?per_page=0')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('per_page');

    $this->actingAs($this->user)
        ->putJson("/api/group-invitations/{$invitationId}/accept")
        ->assertOk()
        ->assertJsonPath('data.status', 'accepted');

    $this->assertDatabaseHas('group_members', [
        'id' => $invitationId,
        'status' => 'accepted',
        'reviewed_by' => $this->user->id,
    ]);
});

it('lets a private-group name invitee decline', function () {
    $this->user->update(['name' => 'declining_member']);
    $invitation = GroupMember::factory()->invitation($this->coach)->create([
        'group_id' => $this->group->id,
        'user_id' => $this->user->id,
    ]);

    $this->actingAs($this->user)
        ->putJson("/api/group-invitations/{$invitation->id}/decline")
        ->assertOk()
        ->assertJsonPath('data.status', 'rejected');
});

it('isolates recipient invitation actions', function () {
    $invitation = GroupMember::factory()->invitation($this->coach)->create([
        'group_id' => $this->group->id,
        'user_id' => $this->user->id,
    ]);
    $other = User::factory()->create();

    $this->actingAs($other)
        ->putJson("/api/group-invitations/{$invitation->id}/accept")
        ->assertNotFound();
});

it('forbids non-owners from inviting by name', function () {
    $target = User::factory()->create(['name' => 'invite_target']);

    $this->actingAs($this->user)
        ->postJson("/api/groups/{$this->group->id}/invitations", ['name' => $target->name])
        ->assertForbidden();
});

it('validates the invited name and prevents inviting the owner', function () {
    $this->actingAs($this->coach)
        ->postJson("/api/groups/{$this->group->id}/invitations", ['name' => 'missing_user'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');

    $this->actingAs($this->coach)
        ->postJson("/api/groups/{$this->group->id}/invitations", ['name' => $this->coach->name])
        ->assertStatus(409);
});

it('rejects a duplicate name invitation', function () {
    $this->user->update(['name' => 'already_invited']);

    $this->actingAs($this->coach)
        ->postJson("/api/groups/{$this->group->id}/invitations", ['name' => 'already_invited'])
        ->assertCreated();

    $this->actingAs($this->coach)
        ->postJson("/api/groups/{$this->group->id}/invitations", ['name' => 'already_invited'])
        ->assertStatus(409);
});

it('does not let an owner review a recipient-side invitation', function () {
    $invitation = GroupMember::factory()->invitation($this->coach)->create([
        'group_id' => $this->group->id,
        'user_id' => $this->user->id,
    ]);

    $this->actingAs($this->coach)
        ->putJson("/api/groups/{$this->group->id}/members/{$invitation->id}/accept")
        ->assertStatus(409);
});
