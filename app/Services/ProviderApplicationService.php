<?php

namespace App\Services;

use App\Enums\ProviderApplicationStatus;
use App\Models\Provider;
use App\Models\ProviderApplication;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ProviderApplicationService
{
    public function __construct(
        private readonly ProviderService $providerService
    ) {}

    /**
     * Submit a pending provider application. A user may only apply if they are a
     * regular user, have no provider profile (including soft-deleted), and have
     * no application already pending.
     */
    public function apply(User $user, array $data): ProviderApplication
    {
        return DB::transaction(function () use ($user, $data): ProviderApplication {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);

            if (! $locked->isRegular()
                || Provider::withTrashed()->where('user_id', $locked->id)->exists()) {
                throw new HttpException(409, trans('providers.application_already_provider'));
            }

            if ($locked->providerApplications()->pending()->exists()) {
                throw new HttpException(409, trans('providers.application_already_pending'));
            }

            return $locked->providerApplications()->create([
                'country_id' => $data['country_id'],
                'phone_number' => $data['phone_number'],
                'headline' => $data['headline'] ?? null,
                'biography' => $data['biography'] ?? null,
                'hour_price' => $data['hour_price'],
                'currency' => $data['currency'],
                'timezone' => $data['timezone'],
                'years_experience' => $data['years_experience'] ?? null,
                'is_active' => $data['is_active'] ?? true,
                'category_ids' => $data['category_ids'],
                'status' => ProviderApplicationStatus::Pending,
            ]);
        });
    }

    /**
     * Approve a pending application: build the real provider profile from the
     * submitted data (reusing the onboarding engine, which flips the role) and
     * stamp the application as approved.
     */
    public function approve(ProviderApplication $application, User $admin): Provider
    {
        if (! $application->isPending()) {
            throw new HttpException(409, trans('providers.application_not_pending'));
        }

        return DB::transaction(function () use ($application, $admin): Provider {
            $provider = $this->providerService->createMarketplaceProfile(
                $application->user,
                [
                    'country_id' => $application->country_id,
                    'phone_number' => $application->phone_number,
                    'headline' => $application->headline,
                    'biography' => $application->biography,
                    'hour_price' => $application->hour_price,
                    'currency' => $application->currency,
                    'timezone' => $application->timezone,
                    'years_experience' => $application->years_experience,
                    'is_active' => $application->is_active,
                    'category_ids' => $application->category_ids,
                ]
            );

            $application->update([
                'status' => ProviderApplicationStatus::Approved,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);

            return $provider;
        });
    }

    public function reject(ProviderApplication $application, User $admin, ?string $note): ProviderApplication
    {
        if (! $application->isPending()) {
            throw new HttpException(409, trans('providers.application_not_pending'));
        }

        $application->update([
            'status' => ProviderApplicationStatus::Rejected,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
            'rejection_note' => $note,
        ]);

        return $application;
    }

    public function latestForUser(int $userId): ?ProviderApplication
    {
        return ProviderApplication::query()
            ->where('user_id', $userId)
            ->latest('id')
            ->first();
    }

    public function list(array $filters, int $perPage): LengthAwarePaginator
    {
        return ProviderApplication::query()
            ->when(
                filled($filters['status'] ?? null),
                fn ($query) => $query->where('status', $filters['status'])
            )
            ->latest('id')
            ->paginate($perPage);
    }
}
