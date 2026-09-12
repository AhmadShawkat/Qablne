<?php

namespace Database\Seeders\Tables;

use App\Models\ProviderApplication;
use Database\Seeders\Support\SeedLookup;
use Illuminate\Database\Seeder;

class ProviderApplicationsTableSeeder extends Seeder
{
    public function run(): void
    {
        $admin = SeedLookup::user('qablne@gmail.com');
        $categoryIds = [SeedLookup::category('Backend Development'), SeedLookup::category('System Design')];

        foreach ([
            ['provider.pending@example.com', 'pending', null, null],
            ['provider.rejected@example.com', 'rejected', $admin, 'More professional experience is required.'],
            ['provider@example.com', 'approved', $admin, null],
        ] as $index => [$email, $status, $reviewer, $note]) {
            ProviderApplication::create([
                'user_id' => SeedLookup::user($email),
                'country_id' => SeedLookup::id('countries', 'iso_code', 'PS'),
                'phone_number' => '59800000'.($index + 1),
                'headline' => 'Backend interview provider application',
                'biography' => 'Experienced developer applying to provide technical interviews.',
                'hour_price' => 40,
                'currency' => 'USD',
                'timezone' => 'Asia/Hebron',
                'years_experience' => 5,
                'is_active' => true,
                'category_ids' => $categoryIds,
                'status' => $status,
                'reviewed_by' => $reviewer,
                'reviewed_at' => $reviewer ? now()->subDay() : null,
                'rejection_note' => $note,
            ]);
        }
    }
}
