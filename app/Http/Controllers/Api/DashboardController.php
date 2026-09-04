<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DashboardProgressRequest;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $service
    ) {}

    /**
     * GET /api/dashboard/progress
     *
     * Authoritative problem-solving progress for the signed-in user. Any
     * authenticated account (user, provider, or admin) may read its own
     * progress; the user id is taken from the session, never the client.
     *
     * Optional ?tz= (an IANA identifier) defines where each calendar day
     * boundary falls for the streak and contribution calendar; it defaults to
     * UTC. Any other query params are validated by DashboardProgressRequest.
     */
    public function progress(DashboardProgressRequest $request): JsonResponse
    {
        $progress = $this->service->progressFor(
            (int) $request->user()->getKey(),
            $request->timezone()
        );

        return $this->success(
            $progress,
            trans('messages.progress_retrieved')
        );
    }
}
