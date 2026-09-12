<?php

namespace Database\Seeders\Tables;

use App\Models\Sheet;
use Database\Seeders\Support\SeedLookup;
use Illuminate\Database\Seeder;

class SheetsTableSeeder extends Seeder
{
    public function run(): void
    {
        Sheet::insert([
            [
                'title' => 'Interview Essentials',
                'description' => 'A public ordered path through common interview patterns.',
                'visibility' => 'public',
                'created_by' => SeedLookup::user('coach@example.com'),
                'group_id' => null,
            ],
            [
                'title' => 'Coach Private Draft',
                'description' => 'A private sheet for testing ownership visibility.',
                'visibility' => 'private',
                'created_by' => SeedLookup::user('coach@example.com'),
                'group_id' => null,
            ],
            [
                'title' => 'Community Weekly Practice',
                'description' => 'A members-only sheet attached to the public group.',
                'visibility' => 'public',
                'created_by' => SeedLookup::user('coach@example.com'),
                'group_id' => SeedLookup::group('Open Algorithms Community'),
            ],
        ]);
    }
}
