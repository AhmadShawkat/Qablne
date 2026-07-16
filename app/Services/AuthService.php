<?php

namespace App\Services;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    public function register(array $data): array
    {
        DB::beginTransaction();
        try {
            $user = User::create([
                'name'     => $data['name'],
                'email'    => $data['email'],
                'password' => $data['password'],
                'role'     => $data['role'],
            ]);

            Profile::create([
                'user_id' => $user->id,
            ]);

            $token = $user->createToken('auth-token')->plainTextToken;

            DB::commit();

            return [
                'user'  => $user->load('profile'),
                'token' => $token,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function login(array $data): ?array
    {
        $user = User::where('email', $data['email'])->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            return null;
        }

        $token = $user->createToken('auth-token')->plainTextToken;

        return [
            'user'  => $user->load('profile'),
            'token' => $token,
        ];
    }

    public function logout(): void
    {
        // Revoke the current token
        request()->user()->currentAccessToken()->delete();
    }
}
