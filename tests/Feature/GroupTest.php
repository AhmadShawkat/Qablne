<?php

use App\Enums\UserRole;
use App\Models\Coach;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create(['role' => UserRole::User]);
    $this->admin = User::factory()->create(['role' => UserRole::Admin]);
    $this->coach = User::factory()->create(['role' => UserRole::User]);
    Coach::factory()->create(['user_id' => $this->coach->id]);
});

function groupPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Sprint Cohort',
        'description' => 'A training group for the summer sprint.',
        'visibility' => 'public',
        'join_policy' => 'open',
    ], $overrides);
}

it('requires authentication to list groups', function () {
    $this->getJson('/api/groups')->assertUnauthorized();
});

it('lets a coach create a group they own', function () {
    $this->actingAs($this->coach)->postJson('/api/groups', groupPayload())
        ->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.name', 'Sprint Cohort')
        ->assertJsonPath('data.join_policy', 'open')
        ->assertJsonStructure([
            'success',
            'message',
            'data' => ['id', 'name', 'description', 'visibility', 'join_policy', 'members_count', 'creator', 'created_at'],
        ]);

    $this->assertDatabaseHas('groups', [
        'name' => 'Sprint Cohort',
        'created_by' => $this->coach->id,
    ]);
});

it('lets an admin create a group', function () {
    $this->actingAs($this->admin)->postJson('/api/groups', groupPayload())
        ->assertCreated();
});

it('forbids a regular user from creating a group', function () {
    $this->actingAs($this->user)->postJson('/api/groups', groupPayload())
        ->assertForbidden();
});

it('validates the group payload', function () {
    $this->actingAs($this->coach)->postJson('/api/groups', [
        'visibility' => 'bogus',
        'join_policy' => 'whenever',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'visibility', 'join_policy']);
});

it('rejects a registration window that closes before it opens', function () {
    $this->actingAs($this->coach)->postJson('/api/groups', groupPayload([
        'registration_opens_at' => now()->addDays(2)->toISOString(),
        'registration_closes_at' => now()->addDay()->toISOString(),
    ]))->assertUnprocessable()
        ->assertJsonValidationErrors('registration_closes_at');
});

it('rejects an invalid list filter with 422', function () {
    $this->actingAs($this->coach)->getJson('/api/groups?visibility=bogus')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('visibility');

    $this->actingAs($this->coach)->getJson('/api/groups?per_page=0')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('per_page');
});

it('lets the owner update the group and forbids a non-owner', function () {
    $group = Group::factory()->ownedBy($this->coach)->create();

    $this->actingAs($this->coach)->putJson("/api/groups/{$group->id}", ['name' => 'Renamed'])
        ->assertOk()
        ->assertJsonPath('data.name', 'Renamed');

    $otherCoach = User::factory()->create(['role' => UserRole::User]);
    Coach::factory()->create(['user_id' => $otherCoach->id]);

    $this->actingAs($otherCoach)->putJson("/api/groups/{$group->id}", ['name' => 'Hijacked'])
        ->assertForbidden();
});

it('lets the owner delete the group and forbids a non-owner', function () {
    $group = Group::factory()->ownedBy($this->coach)->create();

    $this->actingAs($this->user)->deleteJson("/api/groups/{$group->id}")->assertForbidden();

    $this->actingAs($this->coach)->deleteJson("/api/groups/{$group->id}")->assertOk();
    $this->assertDatabaseMissing('groups', ['id' => $group->id]);
});

it('hides private groups from non-members in the list', function () {
    $private = Group::factory()->private()->ownedBy($this->coach)->create();
    $public = Group::factory()->ownedBy($this->coach)->create();

    $response = $this->actingAs($this->user)->getJson('/api/groups')->assertOk();

    $ids = collect($response->json('data'))->pluck('id')->all();
    expect($ids)->toContain($public->id)
        ->and($ids)->not->toContain($private->id);
});

it('forbids viewing a private group as a non-member', function () {
    $private = Group::factory()->private()->ownedBy($this->coach)->create();

    $this->actingAs($this->user)->getJson("/api/groups/{$private->id}")->assertForbidden();
});

it('lets an accepted member view a private group', function () {
    $private = Group::factory()->private()->ownedBy($this->coach)->create();
    GroupMember::factory()->accepted()->create([
        'group_id' => $private->id,
        'user_id' => $this->user->id,
    ]);

    $this->actingAs($this->user)->getJson("/api/groups/{$private->id}")
        ->assertOk()
        ->assertJsonPath('data.is_member', true)
        ->assertJsonPath('data.membership_status', 'accepted')
        ->assertJsonStructure(['data' => ['id', 'name', 'is_member', 'can_manage', 'members_count']]);
});

it('lets an admin see every group', function () {
    $private = Group::factory()->private()->ownedBy($this->coach)->create();

    $response = $this->actingAs($this->admin)->getJson('/api/groups')->assertOk();
    $ids = collect($response->json('data'))->pluck('id')->all();

    expect($ids)->toContain($private->id);
});

it('reports the caller membership status in the list', function () {
    $group = Group::factory()->ownedBy($this->coach)->create();
    GroupMember::factory()->accepted()->create([
        'group_id' => $group->id,
        'user_id' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)->getJson('/api/groups')->assertOk();
    $row = collect($response->json('data'))->firstWhere('id', $group->id);

    expect($row['membership_status'])->toBe('accepted')
        ->and($row['members_count'])->toBe(1);
});

it('reports owner and management state in group summaries', function () {
    $group = Group::factory()->ownedBy($this->coach)->create();

    $response = $this->actingAs($this->coach)->getJson('/api/groups')->assertOk();
    $row = collect($response->json('data'))->firstWhere('id', $group->id);

    expect($row['is_owner'])->toBeTrue()
        ->and($row['can_manage'])->toBeTrue()
        ->and($row['is_member'])->toBeFalse()
        ->and($row['membership_status'])->toBeNull()
        ->and($row)->not->toHaveKey('invite_token');
});

it('forbids a non-owner from listing members', function () {
    $group = Group::factory()->ownedBy($this->coach)->create();

    $this->actingAs($this->user)->getJson("/api/groups/{$group->id}/members")->assertForbidden();
});
