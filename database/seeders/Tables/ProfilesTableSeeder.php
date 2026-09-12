<?php

namespace Database\Seeders\Tables;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProfilesTableSeeder extends Seeder
{
    public function run(): void
    {
        foreach (User::all() as $user) {
            Profile::create([
                'user_id' => $user->id,
                'bio' => "Demo profile for {$user->name}.",
                'linkedin_url' => 'https://www.linkedin.com/in/'.str($user->name)->slug(),
                'github_url' => 'https://github.com/'.str($user->name)->slug(),
            ]);
        }
    }
}
