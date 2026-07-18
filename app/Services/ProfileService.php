<?php

namespace App\Services;

use App\Models\Profile;

class ProfileService extends BaseService
{
    protected string $model = Profile::class;

    /**
     * Retrieve a profile by the user's ID.
     */
    public function getByUserId(int $userId): ?Profile
    {
        return $this->query()->where('user_id', $userId)->first();
    }
}
