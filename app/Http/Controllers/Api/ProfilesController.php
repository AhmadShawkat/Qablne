<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProfileRequest;
use App\Services\ProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfilesController extends Controller
{
    protected ProfileService $profileService;

    public function __construct(ProfileService $profileService)
    {
        $this->profileService = $profileService;
    }

    /**
     * GET /api/profile — show current user's profile.
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        $profile = $this->profileService->getByUserId($user->id);

        if (! $profile) {
            return $this->notFound(trans('messages.not_found', ['model' => trans('models.profile')]));
        }

        $this->authorize('view', $profile);

        return $this->success($profile, trans('messages.retrieved', ['model' => trans('models.profile')]));
    }

    /**
     * PUT /api/profile  — update current user's profile.
     */
    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();

        $profile = $this->profileService->getByUserId($user->id);

        if (! $profile) {
            return $this->notFound(trans('messages.not_found', ['model' => trans('models.profile')]));
        }

        $this->authorize('update', $profile);

        try {
            $profile = $this->profileService->update($profile, $request->validated());

            return $this->success($profile, trans('messages.updated', ['model' => trans('models.profile')]));
        } catch (\Exception $e) {
            logger($e->getMessage());
            return $this->error($e->getMessage());
        }
    }
}
