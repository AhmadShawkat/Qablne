<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Provider;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ProviderService extends BaseService
{
    protected string $model = Provider::class;

    /**
     * List providers, filtered by category, price range, and search.
     * Overrides BaseService::getAll because category is a many-to-many
     * relation and price is a range — neither fits the plain exact-match
     * Filterable trait.
     */
    public function getAll(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Provider::query()
            ->active()
            ->with([
                'user:id,name',
                'user.profile:id,user_id,photo_path',
                'country:id,name,iso_code',
                'categories:id,name',
            ])
            ->withAvg('reviews as reviews_avg_rating', 'rating')
            ->withCount('reviews');

        if (filled($filters['category_id'] ?? null)) {
            $query->whereHas('categories', function ($q) use ($filters) {
                $q->where('categories.id', $filters['category_id']);
            });
        }

        if (filled($filters['country_id'] ?? null)) {
            $query->where('country_id', $filters['country_id']);
        }

        if (filled($filters['min_price'] ?? null)) {
            $query->where('hour_price', '>=', $filters['min_price']);
        }

        if (filled($filters['max_price'] ?? null)) {
            $query->where('hour_price', '<=', $filters['max_price']);
        }

        if (filled($filters['search'] ?? null)) {
            $search = $filters['search'];
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            });
        }

        if (filled($filters['min_rating'] ?? null)) {
            // Keep only providers whose average rating meets the threshold.
            // An explicit grouped subquery behaves identically on SQLite (tests)
            // and MySQL (prod), and naturally excludes unreviewed providers.
            // Inline the sanitized numeric threshold rather than binding it: a
            // bound PHP float is sent to PDO as a string, and SQLite then compares
            // AVG(rating) (numeric) against text — always false. number_format
            // guarantees a dot-decimal literal, and the value is already validated
            // as numeric between 1 and 5, so there is nothing to inject.
            $minRating = number_format((float) $filters['min_rating'], 2, '.', '');
            $query->whereIn('providers.id', function ($sub) use ($minRating) {
                $sub->from('provider_reviews')
                    ->select('provider_id')
                    ->groupBy('provider_id')
                    ->havingRaw("AVG(rating) >= {$minRating}");
            });
        }

        // 'rating' sorts by the aggregate alias; the rest are real columns.
        $sortable = ['hour_price', 'years_experience', 'created_at', 'rating'];
        $sortBy = in_array($filters['sort_by'] ?? null, $sortable, true)
            ? $filters['sort_by']
            : 'created_at';
        $sortColumn = $sortBy === 'rating' ? 'reviews_avg_rating' : $sortBy;
        $sortDir = ($filters['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        return $query
            ->orderBy($sortColumn, $sortDir)
            ->orderBy('id', $sortDir)
            ->paginate($perPage);
    }

    public function getProfile(Provider $provider): Provider
    {
        $provider->load([
            'user:id,name',
            'user.profile:id,user_id,bio,photo_path,linkedin_url,github_url',
            'country:id,name,iso_code,dial_code',
            'categories' => fn ($query) => $query
                ->select(['categories.id', 'categories.name'])
                ->orderBy('categories.name')
                ->orderBy('categories.id'),
        ]);

        return $provider
            ->loadAvg('reviews as reviews_avg_rating', 'rating')
            ->loadCount('reviews');
    }

    public function updateMarketplaceProfile(Provider $provider, array $data): Provider
    {
        $categoryIds = $data['category_ids'];
        $hasBiography = array_key_exists('biography', $data);
        $biography = $data['biography'] ?? null;
        unset($data['category_ids'], $data['biography']);

        return DB::transaction(function () use ($provider, $data, $categoryIds, $hasBiography, $biography) {
            $provider->update($data);
            $provider->categories()->sync($categoryIds);

            if ($hasBiography) {
                $provider->user->profile()->updateOrCreate([], ['bio' => $biography]);
            }

            return $this->getProfile($provider->fresh());
        });
    }

    /*
        Validated onboarding data
                ↓
        Separate categories and biography
                ↓
        Begin transaction
                ↓
        Reload and lock user
                ↓
        Confirm role is regular user
                ↓
        Confirm no provider exists, including deleted ones
                ↓
        Create provider record
                ↓
        Attach categories
                ↓
        Create/update general biography if submitted
                ↓
        Change role to provider
                ↓
        Reload complete provider profile
                ↓
        Commit and return
     */

    public function createMarketplaceProfile(User $user, array $data): Provider
    {
        $categoryIds = $data['category_ids'];
        $hasBiography = array_key_exists('biography', $data);
        $biography = $data['biography'] ?? null;
        unset($data['category_ids'], $data['biography']);

        try {
            return DB::transaction(function () use ($user, $data, $categoryIds, $hasBiography, $biography): Provider {
                $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);

                if (! $lockedUser->isRegular()
                    || Provider::withTrashed()->where('user_id', $lockedUser->id)->exists()) {
                    throw new HttpException(409, trans('providers.already_provider_profile'));
                }

                $provider = $lockedUser->provider()->create($data);
                $provider->categories()->sync($categoryIds);

                if ($hasBiography) {
                    $lockedUser->profile()->updateOrCreate([], ['bio' => $biography]);
                }

                $lockedUser->update(['role' => UserRole::Provider]);

                return $this->getProfile($provider->fresh());
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw new HttpException(
                409,
                trans('providers.onboarding_conflict'),
                $exception
            );
        }
    }
}
