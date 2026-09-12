<?php

namespace Database\Seeders\Tables;

use App\Models\Contest;
use Database\Seeders\Support\SeedLookup;
use Illuminate\Database\Seeder;

class ContestsTableSeeder extends Seeder
{
    public function run(): void
    {
        Contest::create([
            'title' => 'Qablne Beginner Sprint',
            'description' => 'Upcoming individual contest for basic interview patterns.',
            'created_by' => SeedLookup::user('coach@example.com'),
            'starts_at' => now()->addDays(2),
            'ends_at' => now()->addDays(2)->addHours(2),
            'freeze_minutes' => 15,
            'allow_virtual' => true,
            'is_team_based' => false,
            'penalty_per_wrong' => 20,
            'status' => 'published',
        ]);
        Contest::create([
            'title' => 'Algorithms Live Round',
            'description' => 'A running group-scoped contest with submissions.',
            'created_by' => SeedLookup::user('coach@example.com'),
            'group_id' => SeedLookup::group('Open Algorithms Community'),
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHours(2),
            'freeze_minutes' => 30,
            'allow_virtual' => false,
            'is_team_based' => false,
            'penalty_per_wrong' => 20,
            'status' => 'published',
        ]);
        Contest::create([
            'title' => 'Team Championship Archive',
            'description' => 'An ended team contest for standings and history testing.',
            'created_by' => SeedLookup::user('provider.coach@example.com'),
            'starts_at' => now()->subHours(5),
            'ends_at' => now()->subHours(2),
            'freeze_minutes' => 60,
            'allow_virtual' => true,
            'is_team_based' => true,
            'penalty_per_wrong' => 20,
            'status' => 'published',
        ]);
        Contest::create([
            'title' => 'Draft Coach Round',
            'description' => 'Unpublished contest for management UI testing.',
            'created_by' => SeedLookup::user('coach@example.com'),
            'starts_at' => now()->addWeek(),
            'ends_at' => now()->addWeek()->addHours(2),
            'freeze_minutes' => 0,
            'allow_virtual' => false,
            'is_team_based' => false,
            'penalty_per_wrong' => 20,
            'status' => 'draft',
        ]);
    }
}
