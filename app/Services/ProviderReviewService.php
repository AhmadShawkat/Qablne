<?php

namespace App\Services;

use App\Models\Provider;
use App\Models\ProviderReview;
use Illuminate\Pagination\LengthAwarePaginator;

class ProviderReviewService
{
    /**
     * Create the caller's review for a provider, or update it if one already
     * exists (one review per user per provider). Returns the review together
     * with whether it was newly created so the controller can pick 201 vs 200.
     *
     * @param  array{rating: int, comment?: string|null}  $data
     * @return array{review: ProviderReview, created: bool}
     */
    public function upsertFor(Provider $provider, int $userId, array $data): array
    {
        $existed = $provider->reviews()->where('user_id', $userId)->exists();

        $review = $provider->reviews()->updateOrCreate(
            ['user_id' => $userId],
            [
                'rating' => $data['rating'],
                'comment' => $data['comment'] ?? null,
            ]
        );

        $review->load('user:id,name');

        return ['review' => $review, 'created' => ! $existed];
    }

    public function listFor(Provider $provider, int $perPage): LengthAwarePaginator
    {
        return $provider->reviews()
            ->with('user:id,name')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function forUser(Provider $provider, int $userId): ?ProviderReview
    {
        return $provider->reviews()->where('user_id', $userId)->first();
    }

    public function delete(ProviderReview $review): void
    {
        $review->delete();
    }
}
