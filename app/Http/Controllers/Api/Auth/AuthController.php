<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginFormRequest;
use App\Http\Requests\Auth\RegisterFormRequest;
use App\Models\User;
use App\Services\AuthService;
use App\Traits\ApiResponse;

class AuthController extends Controller
{
    use ApiResponse;

    public function __construct(protected AuthService $authService) {}

    public function register(RegisterFormRequest $request)
    {
        $user = $this->authService->register($request->validated());

        return $this->created($this->withCapabilities($user), 'Registration successful');
    }

    public function login(LoginFormRequest $request)
    {

        $user = $this->authService->login($request->validated());

        if (! $user) {
            return $this->unauthorized('Invalid credentials');
        }

        return $this->success($this->withCapabilities($user), 'Login successful');
    }

    public function logout()
    {
        $this->authService->logout();

        return $this->noContent('Logged out successfully');
    }

    public function me()
    {
        return $this->success(
            $this->withCapabilities(auth()->user()->load('profile')),
            'User retrieved'
        );
    }

    /**
     * Stamp the frontend-facing capability flags onto the user payload. Coach is
     * an additive capability (a coaches row), so it can't be read off the role
     * column; the flags let the SPA gate UI without extra round-trips. Applied
     * per-instance (this endpoint only) — never a global accessor — so user
     * listings don't pay the isCoach() query.
     */
    private function withCapabilities(User $user): User
    {
        $user->setAttribute('is_admin', $user->isAdmin());
        $user->setAttribute('is_provider', $user->isProvider());
        $user->setAttribute('is_coach', $user->isCoach());

        return $user;
    }
}
