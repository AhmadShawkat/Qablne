<?php

namespace Database\Seeders\Tables;

use App\Models\GroupMember;
use Database\Seeders\Support\SeedLookup;
use Illuminate\Database\Seeder;

class GroupMembersTableSeeder extends Seeder
{
    public function run(): void
    {
        GroupMember::create([
            'group_id' => SeedLookup::group('Open Algorithms Community'),
            'user_id' => SeedLookup::user('student@example.com'),
            'status' => 'accepted',
            'reviewed_by' => SeedLookup::user('coach@example.com'),
            'reviewed_at' => now()->subDays(2),
        ]);
        GroupMember::create([
            'group_id' => SeedLookup::group('Advanced Interview Cohort'),
            'user_id' => SeedLookup::user('student2@example.com'),
            'status' => 'pending',
        ]);
        GroupMember::create([
            'group_id' => SeedLookup::group('Advanced Interview Cohort'),
            'user_id' => SeedLookup::user('student3@example.com'),
            'status' => 'rejected',
            'reviewed_by' => SeedLookup::user('provider.coach@example.com'),
            'reviewed_at' => now()->subDay(),
            'rejection_note' => 'The current cohort is full.',
        ]);
    }
}
