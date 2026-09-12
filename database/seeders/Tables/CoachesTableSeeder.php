<?php

namespace Database\Seeders\Tables;

use App\Models\Coach;
use Database\Seeders\Support\SeedLookup;
use Illuminate\Database\Seeder;

class CoachesTableSeeder extends Seeder
{
    public function run(): void
    {
        Coach::insert([
            [
                'user_id' => SeedLookup::user('coach@example.com'),
                'bio' => 'ICPC coach focused on algorithms and data structures.',
                'codeforces_url' => 'https://codeforces.com/profile/qablne-coach',
                'leetcode_url' => 'https://leetcode.com/qablne-coach',
                'github_url' => 'https://github.com/qablne-coach',
                'is_active' => true,
            ],
            [
                'user_id' => SeedLookup::user('provider.coach@example.com'),
                'bio' => 'Provider-coach demo account.',
                'codeforces_url' => 'https://codeforces.com/profile/provider-coach',
                'leetcode_url' => null,
                'github_url' => 'https://github.com/provider-coach',
                'is_active' => true,
            ],
        ]);
    }
}
