<?php

namespace Database\Seeders\Tables;

use Database\Seeders\Support\SeedLookup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ContestTeamUserTableSeeder extends Seeder
{
    public function run(): void
    {
        $team = SeedLookup::id('contest_teams', 'name', 'Binary Brigade');
        DB::table('contest_team_user')->insert([
            ['contest_team_id' => $team, 'user_id' => SeedLookup::user('student2@example.com'), 'is_captain' => true],
            ['contest_team_id' => $team, 'user_id' => SeedLookup::user('student3@example.com'), 'is_captain' => false],
        ]);
    }
}
