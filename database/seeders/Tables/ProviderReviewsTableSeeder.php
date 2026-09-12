<?php

namespace Database\Seeders\Tables;

use App\Models\ProviderReview;
use Database\Seeders\Support\SeedLookup;
use Illuminate\Database\Seeder;

class ProviderReviewsTableSeeder extends Seeder
{
    public function run(): void
    {
        ProviderReview::insert([
            [
                'provider_id' => SeedLookup::provider('provider.coach@example.com'),
                'user_id' => SeedLookup::user('student2@example.com'),
                'rating' => 5,
                'comment' => 'Clear explanations and a realistic interview experience.',
            ],
            [
                'provider_id' => SeedLookup::provider('provider@example.com'),
                'user_id' => SeedLookup::user('student@example.com'),
                'rating' => 4,
                'comment' => 'Helpful feedback and good follow-up advice.',
            ],
        ]);
    }
}
