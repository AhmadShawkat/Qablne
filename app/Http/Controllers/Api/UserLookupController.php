<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

class UserLookupController extends Controller
{
    /**
     * GET /api/users/by-name/{name} — resolve a name handle to a public user
     * stub, for the "add someone to a private sheet/contest" UI. Handles are
     * effectively public (like Codeforces profiles); auth is still required.
     */
    public function byName(string $name): JsonResponse
    {
        $user = User::query()
            ->where('name', $name)
            ->firstOr(fn () => throw new HttpException(
                404,
                trans('messages.not_found', ['model' => trans('models.user')])
            ));

        return $this->success(
            ['id' => (int) $user->id, 'name' => $user->name],
            trans('messages.retrieved', ['model' => trans('models.user')])
        );
    }
}
