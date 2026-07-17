<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Requests\UpdateUserRoleRequest;
use App\Http\Requests\UpdateUserStatusRequest;
use App\Models\User;
use App\Services\UserService;
use App\Traits\HasPagination;
use Illuminate\Http\Request;

class UsersController extends Controller
{
    use HasPagination;

    protected UserService $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', User::class);

        try {
            $users = $this->userService->getAll(
                $request->only(['search', 'name', 'email', 'role', 'status', 'sort_by', 'sort_dir']),
                $this->perPage($request)
            );

            return $this->success($users, trans('messages.list_retrieved', ['model' => trans('models.user')]));
        } catch (\Exception $e) {
            logger($e->getMessage());
            return $this->error($e->getMessage(), 500);
        }
    }

    public function store(StoreUserRequest $request)
    {
        $this->authorize('create', User::class);

        try {
            $user = $this->userService->createUser($request->validated());
            return $this->created($user, trans('messages.created', ['model' => trans('models.user')]));
        } catch (\Exception $e) {
            logger($e->getMessage());
            return $this->error($e->getMessage());
        }
    }

    public function show(User $user)
    {
        $this->authorize('view', $user);

        $user->load('profile', 'provider');

        return $this->success($user, trans('messages.retrieved', ['model' => trans('models.user')]));
    }

    public function update(UpdateUserRequest $request, User $user)
    {
        $this->authorize('updateProfile', $user);

        try {
            $user = $this->userService->updateUser($user, $request->validated());
            return $this->success($user, trans('messages.updated', ['model' => trans('models.user')]));
        } catch (\Exception $e) {
            logger($e->getMessage());
            return $this->error($e->getMessage());
        }
    }

    public function destroy(User $user)
    {
        $this->authorize('delete', $user);

        try {
            $this->userService->deleteUser($user);
            return $this->success(null, trans('messages.deleted', ['model' => trans('models.user')]));
        } catch (\Exception $e) {
            logger($e->getMessage());
            return $this->error($e->getMessage());
        }
    }

    public function updateStatus(UpdateUserStatusRequest $request, User $user)
    {
        $this->authorize('updateStatus', $user);

        try {
            $status = $request->enum('status', \App\Enums\UserStatus::class);
            $user = $this->userService->updateStatus($user, $status);
            return $this->success($user, trans('messages.updated', ['model' => trans('models.user')]));
        } catch (\Exception $e) {
            logger($e->getMessage());
            return $this->error($e->getMessage());
        }
    }

    public function updateRole(UpdateUserRoleRequest $request, User $user)
    {
        $this->authorize('updateRole', $user);

        try {
            $role = $request->enum('role', \App\Enums\UserRole::class);
            $user = $this->userService->updateRole($user, $role);
            return $this->success($user, trans('messages.updated', ['model' => trans('models.user')]));
        } catch (\Exception $e) {
            logger($e->getMessage());
            return $this->error($e->getMessage());
        }
    }
}
