<?php

namespace Database\Seeders\Tables;

use App\Models\ContestTeam;
use Database\Seeders\Support\SeedLookup;
use Illuminate\Database\Seeder;

class ContestTeamsTableSeeder extends Seeder
{
    public function run(): void
    {
        ContestTeam::create([
            'contest_id' => SeedLookup::contest('Team Championship Archive'),
            'name' => 'Binary Brigade',
            'created_by' => SeedLookup::user('student2@example.com'),
        ]);
    }
}
