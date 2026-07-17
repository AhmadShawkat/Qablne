<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

//php artisan test --filter=UsersTest

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => UserRole::Admin->value]);
    $this->student = User::factory()->create(['role' => UserRole::Student->value]);
    $this->otherUser = User::factory()->create(['role' => UserRole::Student->value]);
});

// ---------- LIST ----------

it('can list users as admin', function () {
    User::factory()->count(3)->create();

    $response = $this->actingAs($this->admin)->getJson('/api/admin/users');

    $response->assertStatus(200)
        ->assertJsonCount(6, 'data'); // 3 (beforeEach: admin, student, otherUser) + 3 (this test) = 6
});

it('cannot list users as student', function () {
    $response = $this->actingAs($this->student)->getJson('/api/admin/users');

    $response->assertStatus(403);
});

it('cannot list users as guest', function () {
    $response = $this->getJson('/api/admin/users');

    $response->assertStatus(401);
});

// ---------- STORE ----------

it('can create a user as admin', function () {
    $payload = [
        'name'     => 'New User',
        'email'    => 'newuser@example.com',
        'password' => 'Password1!',
        'role'     => UserRole::Student->value,
    ];

    $response = $this->actingAs($this->admin)->postJson('/api/admin/users', $payload);

    $response->assertStatus(201)
        ->assertJsonPath('data.name', 'New User');

    $this->assertDatabaseHas('users', ['email' => 'newuser@example.com']);
});

it('cannot create a user as student', function () {
    $payload = [
        'name'     => 'Student User',
        'email'    => 'student@example.com',
        'password' => 'Password1!',
        'role'     => UserRole::Student->value,
    ];

    $response = $this->actingAs($this->student)->postJson('/api/admin/users', $payload);

    $response->assertStatus(403);
});

it('cannot create a user as guest', function () {
    $payload = [
        'name'     => 'Guest User',
        'email'    => 'guest@example.com',
        'password' => 'Password1!',
        'role'     => UserRole::Student->value,
    ];

    $response = $this->postJson('/api/admin/users', $payload);

    $response->assertStatus(401);
});

// ---------- SHOW ----------

it('can show a user as admin', function () {
    $response = $this->actingAs($this->admin)->getJson('/api/admin/users/'.$this->student->id);

    $response->assertStatus(200)
        ->assertJsonPath('data.id', $this->student->id);
});

it('cannot show a user as student', function () {
    $response = $this->actingAs($this->student)->getJson('/api/admin/users/'.$this->admin->id);

    $response->assertStatus(403);
});

it('cannot show a user as guest', function () {
    $response = $this->getJson('/api/admin/users/'.$this->student->id);

    $response->assertStatus(401);
});

// ---------- UPDATE ----------

it('can update a user as admin', function () {
    $payload = [
        'name'  => 'Updated Name',
        'email' => 'updated@example.com',
    ];

    $response = $this->actingAs($this->admin)->putJson('/api/admin/users/'.$this->student->id, $payload);

    $response->assertStatus(200)
        ->assertJsonPath('data.name', 'Updated Name');

    $this->assertDatabaseHas('users', [
        'id'    => $this->student->id,
        'name'  => 'Updated Name',
        'email' => 'updated@example.com',
    ]);
});

it('cannot update a user as student', function () {
    $payload = ['name' => 'Student Update'];

    $response = $this->actingAs($this->student)->putJson('/api/admin/users/'.$this->admin->id, $payload);

    $response->assertStatus(403);
});

it('cannot update a user as guest', function () {
    $payload = ['name' => 'Guest Update'];

    $response = $this->putJson('/api/admin/users/'.$this->student->id, $payload);

    $response->assertStatus(401);
});

it('allows a user to update their own name and email', function () {
    $payload = [
        'name'  => 'Self Updated',
        'email' => 'selfupdated@example.com',
    ];

    $response = $this->actingAs($this->student)->putJson('/api/admin/users/'.$this->student->id, $payload);

    $response->assertStatus(200)
        ->assertJsonPath('data.name', 'Self Updated');

    $this->assertDatabaseHas('users', [
        'id'    => $this->student->id,
        'name'  => 'Self Updated',
        'email' => 'selfupdated@example.com',
    ]);
});

it('does not allow a user to change their own role or status', function () {
    $payload = [
        'role'   => UserRole::Admin->value,
        'status' => UserStatus::Suspended->value,
    ];

    $response = $this->actingAs($this->student)->putJson('/api/admin/users/'.$this->student->id, $payload);

    $response->assertStatus(200);

    // role and status should remain unchanged
    $this->assertDatabaseHas('users', [
        'id'     => $this->student->id,
        'role'   => UserRole::Student->value,
        'status' => UserStatus::Available->value,
    ]);
});

it('ignores role and status sent to the general update endpoint, even from admin', function () {
    $payload = [
        'role'   => UserRole::Provider->value,
        'status' => UserStatus::Suspended->value,
    ];

    $response = $this->actingAs($this->admin)->putJson('/api/admin/users/'.$this->student->id, $payload);

    $response->assertStatus(200);

    $this->assertDatabaseHas('users', [
        'id'     => $this->student->id,
        'role'   => UserRole::Student->value,   // unchanged
        'status' => UserStatus::Available->value, // unchanged
    ]);
});

it('does not allow a user to update another user', function () {
    $payload = ['name' => 'Hacker'];

    $response = $this->actingAs($this->student)->putJson('/api/admin/users/'.$this->otherUser->id, $payload);

    $response->assertStatus(403);
});

// ---------- DESTROY ----------

it('can delete a user as admin', function () {
    $response = $this->actingAs($this->admin)->deleteJson('/api/admin/users/'.$this->student->id);

    $response->assertStatus(200);

    $this->assertDatabaseMissing('users', ['id' => $this->student->id]);
});

it('cannot delete a user as student', function () {
    $response = $this->actingAs($this->student)->deleteJson('/api/admin/users/'.$this->admin->id);

    $response->assertStatus(403);
});

it('cannot delete a user as guest', function () {
    $response = $this->deleteJson('/api/admin/users/'.$this->student->id);

    $response->assertStatus(401);
});

// ---------- UPDATE STATUS ----------

it('can update user status as admin', function () {
    $payload = ['status' => UserStatus::Suspended->value];

    $response = $this->actingAs($this->admin)->putJson('/api/admin/users/'.$this->student->id.'/status', $payload);

    $response->assertStatus(200);

    $this->assertDatabaseHas('users', [
        'id'     => $this->student->id,
        'status' => UserStatus::Suspended->value,
    ]);
});

it('cannot update user status as student', function () {
    $payload = ['status' => UserStatus::Suspended->value];

    $response = $this->actingAs($this->student)->putJson('/api/admin/users/'.$this->admin->id.'/status', $payload);

    $response->assertStatus(403);
});

it('cannot update user status as guest', function () {
    $payload = ['status' => UserStatus::Suspended->value];

    $response = $this->putJson('/api/admin/users/'.$this->student->id.'/status', $payload);

    $response->assertStatus(401);
});

// ---------- UPDATE ROLE ----------

it('can update user role as admin', function () {
    $payload = ['role' => UserRole::Provider->value];

    $response = $this->actingAs($this->admin)->putJson('/api/admin/users/'.$this->student->id.'/role', $payload);

    $response->assertStatus(200);

    $this->assertDatabaseHas('users', [
        'id'   => $this->student->id,
        'role' => UserRole::Provider->value,
    ]);
});

it('cannot update user role as student', function () {
    $payload = ['role' => UserRole::Admin->value];

    $response = $this->actingAs($this->student)->putJson('/api/admin/users/'.$this->admin->id.'/role', $payload);

    $response->assertStatus(403);
});

it('cannot update user role as guest', function () {
    $payload = ['role' => UserRole::Provider->value];

    $response = $this->putJson('/api/admin/users/'.$this->student->id.'/role', $payload);

    $response->assertStatus(401);
});

// ---------- VALIDATION (STORE) ----------

it('cannot create a user with empty name', function () {
    $payload = [
        'name'     => '',
        'email'    => 'valid@example.com',
        'password' => 'Password1',
        'role'     => UserRole::Student->value,
    ];

    $response = $this->actingAs($this->admin)->postJson('/api/admin/users', $payload);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('name');
});

it('cannot create a user with invalid email', function () {
    $payload = [
        'name'     => 'Valid Name',
        'email'    => 'not-an-email',
        'password' => 'Password1',
        'role'     => UserRole::Student->value,
    ];

    $response = $this->actingAs($this->admin)->postJson('/api/admin/users', $payload);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('email');
});

it('cannot create a user with duplicate email', function () {
    User::factory()->create(['email' => 'existing@example.com']);

    $payload = [
        'name'     => 'Duplicate',
        'email'    => 'existing@example.com',
        'password' => 'Password1',
        'role'     => UserRole::Student->value,
    ];

    $response = $this->actingAs($this->admin)->postJson('/api/admin/users', $payload);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('email');
});

it('cannot create a user with empty password', function () {
    $payload = [
        'name'     => 'No Password',
        'email'    => 'nopassword@example.com',
        'password' => '',
        'role'     => UserRole::Student->value,
    ];

    $response = $this->actingAs($this->admin)->postJson('/api/admin/users', $payload);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('password');
});

it('cannot create a user with invalid role', function () {
    $payload = [
        'name'     => 'Invalid Role',
        'email'    => 'invalidrole@example.com',
        'password' => 'Password1',
        'role'     => 'superadmin',
    ];

    $response = $this->actingAs($this->admin)->postJson('/api/admin/users', $payload);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('role');
});

it('cannot create a user with invalid status', function () {
    $payload = [
        'name'     => 'Invalid Status',
        'email'    => 'invalidstatus@example.com',
        'password' => 'Password1',
        'role'     => UserRole::Student->value,
        'status'   => 'nonexistent',
    ];

    $response = $this->actingAs($this->admin)->postJson('/api/admin/users', $payload);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('status');
});

// ---------- VALIDATION (UPDATE) ----------

it('cannot update a user to an invalid email', function () {
    $payload = ['email' => 'not-email'];

    $response = $this->actingAs($this->admin)->putJson('/api/admin/users/'.$this->student->id, $payload);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('email');
});

it('cannot update a user to a duplicate email', function () {
    $existing = User::factory()->create(['email' => 'existing@example.com']);

    $payload = ['email' => 'existing@example.com'];

    $response = $this->actingAs($this->admin)->putJson('/api/admin/users/'.$this->student->id, $payload);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('email');
});

it('allows updating a user to their own current email', function () {
    $payload = ['email' => $this->student->email];

    $response = $this->actingAs($this->admin)->putJson('/api/admin/users/'.$this->student->id, $payload);

    $response->assertStatus(200);
});

// ---------- VALIDATION (UPDATE STATUS) ----------

it('cannot update status with missing status', function () {
    $response = $this->actingAs($this->admin)->putJson('/api/admin/users/'.$this->student->id.'/status', []);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('status');
});

it('cannot update status with invalid status', function () {
    $payload = ['status' => 'nonexistent'];

    $response = $this->actingAs($this->admin)->putJson('/api/admin/users/'.$this->student->id.'/status', $payload);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('status');
});

// ---------- VALIDATION (UPDATE ROLE) ----------

it('cannot update role with missing role', function () {
    $response = $this->actingAs($this->admin)->putJson('/api/admin/users/'.$this->student->id.'/role', []);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('role');
});

it('cannot update role with invalid role', function () {
    $payload = ['role' => 'superadmin'];

    $response = $this->actingAs($this->admin)->putJson('/api/admin/users/'.$this->student->id.'/role', $payload);

    $response->assertStatus(422)
        ->assertJsonValidationErrors('role');
});
