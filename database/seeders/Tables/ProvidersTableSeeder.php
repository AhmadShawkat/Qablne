<?php

namespace Database\Seeders\Tables;

use Database\Seeders\Support\SeedLookup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProvidersTableSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        DB::table('providers')->insert([
            [
                'user_id' => SeedLookup::user('provider@example.com'),
                'country_id' => SeedLookup::id('countries', 'iso_code', 'PS'),
                'phone_number' => '599111111',
                'headline' => 'Senior backend engineer and interview mentor',
                'hour_price' => 45,
                'currency' => 'USD',
                'timezone' => 'Asia/Hebron',
                'years_experience' => 8,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'user_id' => SeedLookup::user('provider.coach@example.com'),
                'country_id' => SeedLookup::id('countries', 'iso_code', 'JO'),
                'phone_number' => '790222222',
                'headline' => 'Competitive programming coach and software architect',
                'hour_price' => 70,
                'currency' => 'USD',
                'timezone' => 'Asia/Amman',
                'years_experience' => 12,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }
}
