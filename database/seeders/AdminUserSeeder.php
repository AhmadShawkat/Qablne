<?php

namespace Database\Seeders;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::create([
            'name'     => 'Admin',
            'email'    => 'qablne@gmail.com',
            'password' => Hash::make('Password1!'),
            'role'     => 'admin',
        ]);

        Profile::create([
            'user_id'   => $user->id,
        ]);
    }
}
