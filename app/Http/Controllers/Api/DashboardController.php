<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
     */
    public function progress(Request $request): JsonResponse
    {
        $progress = $this->service->progressFor(
            (int) $request->user()->getKey()
        );

        return $this->success(
            $progress,
            trans('messages.progress_retrieved')
        );
    }
}
