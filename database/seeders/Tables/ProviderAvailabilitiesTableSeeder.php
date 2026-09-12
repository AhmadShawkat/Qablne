<?php

namespace Database\Seeders\Tables;

use App\Models\ProviderAvailability;
use Database\Seeders\Support\SeedLookup;
use Illuminate\Database\Seeder;

class ProviderAvailabilitiesTableSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['provider@example.com', 1, 60, 3],
            ['provider.coach@example.com', 2, 30, 4],
        ] as [$email, $day, $recurringDuration, $dateOffset]) {
            $providerId = SeedLookup::provider($email);
            ProviderAvailability::create([
                'provider_id' => $providerId,
                'is_recurring' => true,
                'day_of_week' => $day,
                'start_time' => '09:00:00',
                'end_time' => '13:00:00',
                'slot_duration_minutes' => $recurringDuration,
            ]);
            ProviderAvailability::create([
                'provider_id' => $providerId,
                'is_recurring' => false,
                'specific_date' => now()->addDays($dateOffset)->toDateString(),
                'start_time' => '15:00:00',
                'end_time' => '18:00:00',
                'slot_duration_minutes' => 90,
            ]);
        }
    }
}
