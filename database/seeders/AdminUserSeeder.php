<?php

namespace Database\Seeders;

use App\Models\Profile;
use App\Models\User;
use Database\Seeders\Tables\UsersTableSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Legacy focused seeder retained for tests that need only an administrator.
 * Fresh installations use UsersTableSeeder as the canonical users-table seeder.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(['email' => 'qablne@gmail.com'], [
            'name' => 'Admin',
            'password' => Hash::make(UsersTableSeeder::PASSWORD),
            'role' => 'admin',
            'status' => 'available',
        ]);
        $admin->forceFill(['email_verified_at' => now()])->save();

        Profile::updateOrCreate(['user_id' => $admin->id], [
            'bio' => 'Qablne platform administrator.',
        ]);
    }
}
