<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApplyProviderRequest;
use App\Http\Requests\ListProviderApplicationsRequest;
use App\Http\Requests\RejectProviderApplicationRequest;
use App\Http\Resources\ProviderApplicationResource;
use App\Models\ProviderApplication;
use App\Services\ProviderApplicationService;
use App\Traits\HasPagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProviderApplicationController extends Controller
{
    use HasPagination;

    public function __construct(
        private readonly ProviderApplicationService $service
    ) {}

    /**
     * POST /api/provider/applications — a regular user applies to become a
     * provider. The submission is pending until an admin approves it.
     */
    public function store(ApplyProviderRequest $request): JsonResponse
    {
        $this->authorize('create', ProviderApplication::class);

        $application = $this->service->apply($request->user(), $request->validated());

        return $this->created(
            ProviderApplicationResource::make($application)->resolve($request),
            trans('messages.created', ['model' => trans('models.provider_application')])
        );
    }

    /**
     * GET /api/provider/application — the caller's latest application.
     */
    public function showOwn(Request $request): JsonResponse
    {
        $application = $this->service->latestForUser((int) $request->user()->getKey());

        if (! $application) {
            return $this->notFound(trans('providers.application_not_found'));
        }

        $this->authorize('view', $application);

        return $this->success(
            ProviderApplicationResource::make($application)->resolve($request),
            trans('messages.retrieved', ['model' => trans('models.provider_application')])
        );
    }

    /**
     * GET /api/admin/provider-applications — admin queue.
     */
    public function index(ListProviderApplicationsRequest $request): JsonResponse
    {
        $this->authorize('viewAny', ProviderApplication::class);

        $applications = $this->service->list($request->validated(), $this->perPage($request));
        $applications->through(
            fn (ProviderApplication $application) => ProviderApplicationResource::make($application)
                ->resolve($request)
        );

        return $this->success(
            $applications,
            trans('messages.list_retrieved', ['model' => trans('models.provider_application')])
        );
    }

    /**
     * GET /api/admin/provider-applications/{application}
     */
    public function show(Request $request, ProviderApplication $application): JsonResponse
    {
        $this->authorize('view', $application);

        return $this->success(
            ProviderApplicationResource::make($application)->resolve($request),
            trans('messages.retrieved', ['model' => trans('models.provider_application')])
        );
    }

    /**
     * PUT /api/admin/provider-applications/{application}/approve
     */
    public function approve(Request $request, ProviderApplication $application): JsonResponse
    {
        $this->authorize('approve', $application);

        $this->service->approve($application, $request->user());

        return $this->success(
            ProviderApplicationResource::make($application->fresh())->resolve($request),
            trans('providers.application_approved')
        );
    }

    /**
     * PUT /api/admin/provider-applications/{application}/reject
     */
    public function reject(RejectProviderApplicationRequest $request, ProviderApplication $application): JsonResponse
    {
        $this->authorize('reject', $application);

        $application = $this->service->reject(
            $application,
            $request->user(),
            $request->validated('note')
        );

        return $this->success(
            ProviderApplicationResource::make($application)->resolve($request),
            trans('providers.application_rejected')
        );
    }
}
