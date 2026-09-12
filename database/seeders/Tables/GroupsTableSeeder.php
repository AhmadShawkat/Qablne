<?php

namespace Database\Seeders\Tables;

use App\Models\Group;
use Database\Seeders\Support\SeedLookup;
use Illuminate\Database\Seeder;

class GroupsTableSeeder extends Seeder
{
    public function run(): void
    {
        Group::create([
            'name' => 'Open Algorithms Community',
            'description' => 'A public practice group with automatic membership approval.',
            'created_by' => SeedLookup::user('coach@example.com'),
            'visibility' => 'public',
            'join_policy' => 'open',
            'registration_opens_at' => now()->subWeek(),
            'registration_closes_at' => now()->addMonth(),
        ]);
        Group::create([
            'name' => 'Advanced Interview Cohort',
            'description' => 'A private coached cohort requiring approval.',
            'created_by' => SeedLookup::user('provider.coach@example.com'),
            'visibility' => 'private',
            'join_policy' => 'approval_required',
        ]);
    }
}
