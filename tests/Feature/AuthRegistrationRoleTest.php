<?php

use App\Enums\UserRole;
use App\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('always registers a regular user without accepting a privileged role', function () {
    request()->setLaravelSession(app('session')->driver());

    $user = app(AuthService::class)->register([
        'name' => 'regular_user',
        'email' => 'regular@example.com',
        'password' => 'Password1',
        'role' => UserRole::Provider->value,
    ]);

    expect($user->role)->toBe(UserRole::User);

    $this->assertDatabaseHas('users', [
        'email' => 'regular@example.com',
        'role' => UserRole::User->value,
    ]);
});
