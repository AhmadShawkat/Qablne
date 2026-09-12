<?php

namespace Database\Seeders\Tables;

use Database\Seeders\Support\SeedLookup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class QuestionTagTableSeeder extends Seeder
{
    public function run(): void
    {
        $pairs = [
            ['Two Sum Indices', 'arrays'], ['Two Sum Indices', 'hash-table'],
            ['First Occurrence in Sorted Array', 'arrays'], ['First Occurrence in Sorted Array', 'binary-search'],
            ['Shortest Path in an Unweighted Graph', 'graphs'],
            ['Implement an Integer Stack', 'oop'], ['Design a Bank Account', 'oop'],
            ['Top Engineering Salaries', 'sql'], ['High-Value Customers', 'sql'],
        ];

        DB::table('question_tag')->insert(array_map(fn (array $pair) => [
            'question_id' => SeedLookup::question($pair[0]),
            'tag_id' => SeedLookup::id('tags', 'name', $pair[1]),
        ], $pairs));
    }
}
