<?php

namespace Database\Seeders\Tables;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsersTableSeeder extends Seeder
{
    public const PASSWORD = 'Password1!';

    public function run(): void
    {
        $now = now();
        $password = Hash::make(self::PASSWORD);
        // `name` is the unique ASCII handle (^[A-Za-z0-9_]{3,30}$), so seed
        // handles rather than free-form display names.
        $rows = [
            ['Admin', 'qablne@gmail.com', 'admin', 'available'],
            ['student_one', 'student@example.com', 'user', 'available'],
            ['student_two', 'student2@example.com', 'user', 'available'],
            ['student_three', 'student3@example.com', 'user', 'available'],
            ['provider_one', 'provider@example.com', 'provider', 'available'],
            ['provider_coach', 'provider.coach@example.com', 'provider', 'available'],
            ['coach_one', 'coach@example.com', 'user', 'available'],
            ['provider_applicant', 'provider.pending@example.com', 'user', 'available'],
            ['rejected_provider', 'provider.rejected@example.com', 'user', 'available'],
            ['coach_applicant', 'coach.pending@example.com', 'user', 'available'],
            ['rejected_coach', 'coach.rejected@example.com', 'user', 'available'],
            ['suspended_user', 'suspended@example.com', 'user', 'suspended'],
            ['blocked_user', 'blocked@example.com', 'user', 'blocked'],
        ];

        User::insert(array_map(fn (array $row) => [
            'name' => $row[0],
            'email' => $row[1],
            'password' => $password,
            'role' => $row[2],
            'status' => $row[3],
            'email_verified_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ], $rows));
    }
}
