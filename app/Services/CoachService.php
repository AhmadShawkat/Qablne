<?php

namespace App\Services;

use App\Models\Coach;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CoachService extends BaseService
{
    protected string $model = Coach::class;

    /**
     * Build a coach profile for a user. Unlike provider onboarding this does
     * NOT touch the users.role column — coach is an additive capability, so a
     * regular user or a provider can both become coaches.
     */
    public function createCoachProfile(User $user, array $data): Coach
    {
        $categoryIds = $data['category_ids'] ?? [];
        unset($data['category_ids']);

        return DB::transaction(function () use ($user, $data, $categoryIds): Coach {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);

            if (Coach::withTrashed()->where('user_id', $lockedUser->id)->exists()) {
                throw new HttpException(409, trans('coaches.already_coach_profile'));
            }

            $coach = $lockedUser->coach()->create($data);
            $coach->categories()->sync($categoryIds);

            return $this->getProfile($coach->fresh());
        });
    }

    public function getProfile(Coach $coach): Coach
    {
        return $coach->load([
            'user:id,name',
            'categories' => fn ($query) => $query
                ->select(['categories.id', 'categories.name'])
                ->orderBy('categories.name')
                ->orderBy('categories.id'),
        ]);
    }

    public function updateCoachProfile(Coach $coach, array $data): Coach
    {
        $hasCategories = array_key_exists('category_ids', $data);
        $categoryIds = $data['category_ids'] ?? [];
        unset($data['category_ids']);

        return DB::transaction(function () use ($coach, $data, $hasCategories, $categoryIds): Coach {
            $coach->update($data);

            if ($hasCategories) {
                $coach->categories()->sync($categoryIds);
            }

            return $this->getProfile($coach->fresh());
        });
    }
}
