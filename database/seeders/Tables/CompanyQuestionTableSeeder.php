<?php

namespace Database\Seeders\Tables;

use Database\Seeders\Support\SeedLookup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CompanyQuestionTableSeeder extends Seeder
{
    public function run(): void
    {
        $pairs = [
            ['Two Sum Indices', 'Google'], ['Two Sum Indices', 'Amazon'],
            ['First Occurrence in Sorted Array', 'Microsoft'], ['First Occurrence in Sorted Array', 'Meta'],
            ['Shortest Path in an Unweighted Graph', 'Google'],
            ['Implement an Integer Stack', 'Microsoft'], ['Design a Bank Account', 'Microsoft'],
            ['Top Engineering Salaries', 'Amazon'], ['High-Value Customers', 'Meta'],
        ];

        DB::table('company_question')->insert(array_map(fn (array $pair) => [
            'question_id' => SeedLookup::question($pair[0]),
            'company_id' => SeedLookup::id('companies', 'name', $pair[1]),
        ], $pairs));
    }
}
