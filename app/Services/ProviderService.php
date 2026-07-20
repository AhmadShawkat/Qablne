<?php

namespace App\Services;

use App\Models\Provider;
use App\Models\ProviderAvailability;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;

class ProviderService extends BaseService
{
    protected string $model = Provider::class;

    /**
     * List providers, filtered by category, price range, and search.
     * Overrides BaseService::getAll because category is a many-to-many
     * relation and price is a range — neither fits the plain exact-match
     * Filterable trait.
     *
     * @param  array  $filters
     * @param  int  $perPage
     */
    public function getAll(array $filters = [], int $perPage = 15) : LengthAwarePaginator
    {
        $query = Provider::query()->with(['user', 'country', 'categories']);

        if (! empty($filters['category_id'])) {
            $query->whereHas('categories', function ($q) use ($filters) {
                $q->where('categories.id', $filters['category_id']);
            });
        }

        if (! empty($filters['min_price'])) {
            $query->where('hour_price', '>=', $filters['min_price']);
        }

        if (! empty($filters['max_price'])) {
            $query->where('hour_price', '<=', $filters['max_price']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            });
        }

        $sortBy  = $filters['sort_by']  ?? 'created_at';
        $sortDir = $filters['sort_dir'] ?? 'desc';
        $query->orderBy($sortBy, $sortDir);

        return $query->paginate($perPage);
    }

    public function getAllAvailabilities(int $providerId)
    {
        return ProviderAvailability::where('provider_id', $providerId)->get();
    }

    public function createAvailability(array $data)
    {
        $data['start_time'] = Carbon::createFromFormat('H:i', $data['start_time'])->format('H:i:s');
        $data['end_time']   = Carbon::createFromFormat('H:i', $data['end_time'])->format('H:i:s');

        return ProviderAvailability::create($data);
    }

    public function deleteAvailability(ProviderAvailability $availability)
    {
        return $availability->delete();
    }
}
