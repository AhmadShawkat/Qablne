<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProfileRequest;
use App\Services\ProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ProfileController extends Controller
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

        $data = $request->validated();

        // `name` is the users-table handle, not a profile field. It is immutable
        // except during the yearly Jan 1–2 window (once per year); a rename outside
        // that window is a 409 conflict. Unchanged names are a no-op (not a rename),
        // so re-submitting the same name is always allowed. Handled before the
        // try/catch so the 409 surfaces instead of being swallowed as a 500.
        if (array_key_exists('name', $data)) {
            $newName = $data['name'];
            unset($data['name']);

            if ($newName !== $user->name) {
                if (! $user->canRenameNow()) {
                    throw new HttpException(409, trans('messages.name_change_not_allowed'));
                }

                // Assign directly: `name_changed_at` is intentionally not mass
                // assignable (clients must never set it), so update() would drop it.
                $user->name = $newName;
                $user->name_changed_at = now();
                $user->save();
            }
        }

        try {
            $profile = $this->profileService->update($profile, $data);

            return $this->success($profile, trans('messages.updated', ['model' => trans('models.profile')]));
        } catch (\Exception $e) {
            logger($e->getMessage());

            return $this->error($e->getMessage());
        }
    }
}
