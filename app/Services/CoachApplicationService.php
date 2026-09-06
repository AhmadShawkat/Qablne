<?php

namespace App\Services;

use App\Enums\CoachApplicationStatus;
use App\Models\Coach;
use App\Models\CoachApplication;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CoachApplicationService
{
    public function __construct(
        private readonly CoachService $coachService
    ) {}

    /**
     * Submit a pending coach application. A user may apply only if they are not
     * an admin, have no coach profile (including soft-deleted), and have no
     * application already pending. Providers are allowed to apply.
     */
    public function apply(User $user, array $data): CoachApplication
    {
        return DB::transaction(function () use ($user, $data): CoachApplication {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($locked->isAdmin()
                || Coach::withTrashed()->where('user_id', $locked->id)->exists()) {
                throw new HttpException(409, trans('coaches.application_already_coach'));
            }

            if ($locked->coachApplications()->pending()->exists()) {
                throw new HttpException(409, trans('coaches.application_already_pending'));
            }

            return $locked->coachApplications()->create([
                'motivation' => $data['motivation'],
                'bio' => $data['bio'] ?? null,
                'codeforces_url' => $data['codeforces_url'] ?? null,
                'leetcode_url' => $data['leetcode_url'] ?? null,
                'github_url' => $data['github_url'] ?? null,
                'category_ids' => $data['category_ids'],
                'status' => CoachApplicationStatus::Pending,
            ]);
        });
    }

    /**
     * Approve a pending application: build the coach profile from the submitted
     * data (without touching the role) and stamp the application as approved.
     */
    public function approve(CoachApplication $application, User $admin): Coach
    {
        if (! $application->isPending()) {
            throw new HttpException(409, trans('coaches.application_not_pending'));
        }

        return DB::transaction(function () use ($application, $admin): Coach {
            $coach = $this->coachService->createCoachProfile(
                $application->user,
                [
                    'bio' => $application->bio,
                    'codeforces_url' => $application->codeforces_url,
                    'leetcode_url' => $application->leetcode_url,
                    'github_url' => $application->github_url,
                    'category_ids' => $application->category_ids,
                ]
            );

            $application->update([
                'status' => CoachApplicationStatus::Approved,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);

            return $coach;
        });
    }

    public function reject(CoachApplication $application, User $admin, ?string $note): CoachApplication
    {
        if (! $application->isPending()) {
            throw new HttpException(409, trans('coaches.application_not_pending'));
        }

        $application->update([
            'status' => CoachApplicationStatus::Rejected,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
            'rejection_note' => $note,
        ]);

        return $application;
    }

    public function latestForUser(int $userId): ?CoachApplication
    {
        return CoachApplication::query()
            ->where('user_id', $userId)
            ->latest('id')
            ->first();
    }

    public function list(array $filters, int $perPage): LengthAwarePaginator
    {
        return CoachApplication::query()
            ->when(
                filled($filters['status'] ?? null),
                fn ($query) => $query->where('status', $filters['status'])
            )
            ->latest('id')
            ->paginate($perPage);
    }
}
