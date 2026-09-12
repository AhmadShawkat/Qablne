<?php

namespace Database\Seeders\Tables;

use Database\Seeders\Support\SeedLookup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategoryProviderTableSeeder extends Seeder
{
    public function run(): void
    {
        $first = SeedLookup::provider('provider@example.com');
        $second = SeedLookup::provider('provider.coach@example.com');

        DB::table('category_provider')->insert([
            ['provider_id' => $first, 'category_id' => SeedLookup::category('Backend Development')],
            ['provider_id' => $first, 'category_id' => SeedLookup::category('System Design')],
            ['provider_id' => $first, 'category_id' => SeedLookup::category('SQL')],
            ['provider_id' => $second, 'category_id' => SeedLookup::category('Algorithms')],
            ['provider_id' => $second, 'category_id' => SeedLookup::category('Dynamic Programming')],
            ['provider_id' => $second, 'category_id' => SeedLookup::category('Graphs')],
        ]);
    }
}
