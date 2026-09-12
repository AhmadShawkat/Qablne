<?php

namespace Database\Seeders\Tables;

use App\Models\CoachApplication;
use Database\Seeders\Support\SeedLookup;
use Illuminate\Database\Seeder;

class CoachApplicationsTableSeeder extends Seeder
{
    public function run(): void
    {
        $admin = SeedLookup::user('qablne@gmail.com');
        $categoryIds = [SeedLookup::category('Algorithms'), SeedLookup::category('Data Structures')];

        foreach ([
            ['coach.pending@example.com', 'pending', null, null],
            ['coach.rejected@example.com', 'rejected', $admin, 'Please include more coaching evidence.'],
            ['coach@example.com', 'approved', $admin, null],
        ] as [$email, $status, $reviewer, $note]) {
            $slug = str($email)->before('@')->slug();
            CoachApplication::create([
                'user_id' => SeedLookup::user($email),
                'motivation' => 'I want to help students prepare for technical interviews.',
                'bio' => 'Competitive programming and interview preparation mentor.',
                'codeforces_url' => "https://codeforces.com/profile/{$slug}",
                'leetcode_url' => "https://leetcode.com/{$slug}",
                'github_url' => "https://github.com/{$slug}",
                'category_ids' => $categoryIds,
                'status' => $status,
                'reviewed_by' => $reviewer,
                'reviewed_at' => $reviewer ? now()->subDay() : null,
                'rejection_note' => $note,
            ]);
        }
    }
}
