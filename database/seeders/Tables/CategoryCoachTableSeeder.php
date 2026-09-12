<?php

namespace Database\Seeders\Tables;

use Database\Seeders\Support\SeedLookup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategoryCoachTableSeeder extends Seeder
{
    public function run(): void
    {
        $coach = SeedLookup::id('coaches', 'user_id', SeedLookup::user('coach@example.com'));
        $dual = SeedLookup::id('coaches', 'user_id', SeedLookup::user('provider.coach@example.com'));

        DB::table('category_coach')->insert([
            ['coach_id' => $coach, 'category_id' => SeedLookup::category('Algorithms')],
            ['coach_id' => $coach, 'category_id' => SeedLookup::category('Data Structures')],
            ['coach_id' => $dual, 'category_id' => SeedLookup::category('System Design')],
            ['coach_id' => $dual, 'category_id' => SeedLookup::category('Graphs')],
        ]);
    }
}
