<?php

namespace App\Services;

use App\Models\Provider;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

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
            ]);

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

        $sortable = ['hour_price', 'years_experience', 'created_at'];
        $sortBy = in_array($filters['sort_by'] ?? null, $sortable, true)
            ? $filters['sort_by']
            : 'created_at';
        $sortDir = ($filters['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        return $query
            ->orderBy($sortBy, $sortDir)
            ->orderBy('id', $sortDir)
            ->paginate($perPage);
    }

    public function getProfile(Provider $provider): Provider
    {
        return $provider->load([
            'user:id,name',
            'user.profile:id,user_id,bio,photo_path,linkedin_url,github_url',
            'country:id,name,iso_code',
            'categories' => fn ($query) => $query
                ->select(['categories.id', 'categories.name'])
                ->orderBy('categories.name')
                ->orderBy('categories.id'),
        ]);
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
}
