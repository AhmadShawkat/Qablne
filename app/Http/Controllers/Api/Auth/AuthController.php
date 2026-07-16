<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginFormRequest;
use App\Http\Requests\Auth\RegisterFormRequest;
use App\Services\AuthService;
use App\Traits\ApiResponse;

class AuthController extends Controller
{
    use ApiResponse;

    public function __construct(protected AuthService $authService)
    {}

    public function register(RegisterFormRequest $request)
    {
        $result = $this->authService->register($request->validated());

        return $this->created([
            'user'  => $result['user'],
            'token' => $result['token'],
        ], 'Registration successful');
    }

    public function login(LoginFormRequest $request)
    {
        $result = $this->authService->login($request->validated());

        if (!$result) {
            return $this->unauthorized('Invalid credentials');
        }

        return $this->success([
            'user'  => $result['user'],
            'token' => $result['token'],
        ], 'Login successful');
    }

    public function logout()
    {
        $this->authService->logout();

        return $this->noContent('Logged out successfully');
    }

    public function me()
    {
        return $this->success(
            auth()->user()->load('profile'),
            'User retrieved'
        );
    }
}
