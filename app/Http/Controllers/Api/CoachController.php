<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateCoachProfileRequest;
use App\Http\Resources\CoachProfileResource;
use App\Models\Coach;
use App\Services\CoachService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CoachController extends Controller
{
    public function __construct(
        private readonly CoachService $service
    ) {}

    /**
     * GET /api/coach/profile — the caller's own coach profile.
     */
    public function getProfile(Request $request): JsonResponse
    {
        $this->authorize('viewOwn', Coach::class);
        $coach = $request->user()->coach;

        if (! $coach) {
            return $this->notFound(trans('coaches.no_coach_profile'));
        }

        return $this->success(
            CoachProfileResource::make($this->service->getProfile($coach))->resolve($request),
            trans('messages.retrieved', ['model' => trans('models.coach')])
        );
    }

    /**
     * PUT /api/coach/profile — update the caller's own coach profile.
     */
    public function updateProfile(UpdateCoachProfileRequest $request): JsonResponse
    {
        $this->authorize('updateOwn', Coach::class);
        $coach = $request->user()->coach;

        if (! $coach) {
            return $this->notFound(trans('coaches.no_coach_profile'));
        }

        $coach = $this->service->updateCoachProfile($coach, $request->validated());

        return $this->success(
            CoachProfileResource::make($coach)->resolve($request),
            trans('messages.updated', ['model' => trans('models.coach')])
        );
    }
}
