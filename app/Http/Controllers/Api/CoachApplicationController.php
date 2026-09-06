<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApplyCoachRequest;
use App\Http\Requests\ListCoachApplicationsRequest;
use App\Http\Requests\RejectCoachApplicationRequest;
use App\Http\Resources\CoachApplicationResource;
use App\Models\CoachApplication;
use App\Services\CoachApplicationService;
use App\Traits\HasPagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CoachApplicationController extends Controller
{
    use HasPagination;

    public function __construct(
        private readonly CoachApplicationService $service
    ) {}

    /**
     * POST /api/coach/applications — a user applies to become a coach. The
     * submission is pending until an admin approves it.
     */
    public function store(ApplyCoachRequest $request): JsonResponse
    {
        $this->authorize('create', CoachApplication::class);

        $application = $this->service->apply($request->user(), $request->validated());

        return $this->created(
            CoachApplicationResource::make($application)->resolve($request),
            trans('messages.created', ['model' => trans('models.coach_application')])
        );
    }

    /**
     * GET /api/coach/application — the caller's latest application.
     */
    public function showOwn(Request $request): JsonResponse
    {
        $application = $this->service->latestForUser((int) $request->user()->getKey());

        if (! $application) {
            return $this->notFound(trans('coaches.application_not_found'));
        }

        $this->authorize('view', $application);

        return $this->success(
            CoachApplicationResource::make($application)->resolve($request),
            trans('messages.retrieved', ['model' => trans('models.coach_application')])
        );
    }

    /**
     * GET /api/admin/coach-applications — admin queue.
     */
    public function index(ListCoachApplicationsRequest $request): JsonResponse
    {
        $this->authorize('viewAny', CoachApplication::class);

        $applications = $this->service->list($request->validated(), $this->perPage($request));
        $applications->through(
            fn (CoachApplication $application) => CoachApplicationResource::make($application)
                ->resolve($request)
        );

        return $this->success(
            $applications,
            trans('messages.list_retrieved', ['model' => trans('models.coach_application')])
        );
    }

    /**
     * GET /api/admin/coach-applications/{application}
     */
    public function show(Request $request, CoachApplication $application): JsonResponse
    {
        $this->authorize('view', $application);

        return $this->success(
            CoachApplicationResource::make($application)->resolve($request),
            trans('messages.retrieved', ['model' => trans('models.coach_application')])
        );
    }

    /**
     * PUT /api/admin/coach-applications/{application}/approve
     */
    public function approve(Request $request, CoachApplication $application): JsonResponse
    {
        $this->authorize('approve', $application);

        $this->service->approve($application, $request->user());

        return $this->success(
            CoachApplicationResource::make($application->fresh())->resolve($request),
            trans('coaches.application_approved')
        );
    }

    /**
     * PUT /api/admin/coach-applications/{application}/reject
     */
    public function reject(RejectCoachApplicationRequest $request, CoachApplication $application): JsonResponse
    {
        $this->authorize('reject', $application);

        $application = $this->service->reject(
            $application,
            $request->user(),
            $request->validated('note')
        );

        return $this->success(
            CoachApplicationResource::make($application)->resolve($request),
            trans('coaches.application_rejected')
        );
    }
}
