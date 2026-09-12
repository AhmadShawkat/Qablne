<?php

namespace Database\Seeders\Tables;

use App\Models\ContestParticipant;
use Database\Seeders\Support\SeedLookup;
use Illuminate\Database\Seeder;

class ContestParticipantsTableSeeder extends Seeder
{
    public function run(): void
    {
        ContestParticipant::create([
            'contest_id' => SeedLookup::contest('Qablne Beginner Sprint'),
            'user_id' => SeedLookup::user('student@example.com'),
            'type' => 'individual',
        ]);
        ContestParticipant::create([
            'contest_id' => SeedLookup::contest('Algorithms Live Round'),
            'user_id' => SeedLookup::user('student@example.com'),
            'type' => 'individual',
        ]);
        ContestParticipant::create([
            'contest_id' => SeedLookup::contest('Team Championship Archive'),
            'team_id' => SeedLookup::id('contest_teams', 'name', 'Binary Brigade'),
            'type' => 'team',
        ]);
    }
}
