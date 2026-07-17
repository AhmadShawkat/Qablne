<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;

class UserService extends BaseService
{
    public function __construct()
    {
        parent::__construct();
    }

    protected function model(): string
    {
        return User::class;
    }

    public function updateUser(User $user, array $data): User
    {
        $user->update($data);
        return $user->fresh();
    }

    public function updateStatus(User $user, UserStatus $status): User
    {
        $user->update(['status' => $status]);
        return $user->fresh();
    }

    public function updateRole(User $user, UserRole $role): User
    {
        $user->update(['role' => $role]);
        return $user->fresh();
    }

    public function createUser(array $data): User
    {
        return $this->create($data);
    }

    public function deleteUser(User $user): bool
    {
        return $user->delete();
    }
}
