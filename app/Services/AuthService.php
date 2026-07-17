<?php

namespace App\Services;

use App\Enums\UserStatus;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    public function register(array $data): User
    {
        DB::beginTransaction();
        try {
            $user = User::create([
                'name'     => $data['name'],
                'email'    => $data['email'],
                'password' => Hash::make($data['password']),
                'role'     => $data['role'],
            ]);

            Profile::create([
                'user_id' => $user->id,
            ]);

            Auth::guard('web')->login($user);
            request()->session()->regenerate();

            DB::commit();

            return $user->load('profile');
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function login(array $data): ?User
    {
        if (!Auth::attempt([
            'email'    => $data['email'],
            'password' => $data['password'],
        ])) {
            return null;
        }

        $user = Auth::guard('web')->user();

        // Prevent suspended/blocked users from logging in
        if ($user->status !== UserStatus::Available) {
            Auth::guard('web')->logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();
            return null;
        }

        request()->session()->regenerate();

        return $user->load('profile');
    }

    public function logout(): void
    {
        Auth::guard('web')->logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
    }
}
