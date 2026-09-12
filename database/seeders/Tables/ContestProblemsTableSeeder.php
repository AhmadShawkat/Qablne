<?php

namespace Database\Seeders\Tables;

use Database\Seeders\Support\SeedLookup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ContestProblemsTableSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['Qablne Beginner Sprint', 'Two Sum Indices', 'A', 1],
            ['Qablne Beginner Sprint', 'First Occurrence in Sorted Array', 'B', 2],
            ['Algorithms Live Round', 'Two Sum Indices', 'A', 1],
            ['Algorithms Live Round', 'Shortest Path in an Unweighted Graph', 'B', 2],
            ['Team Championship Archive', 'First Occurrence in Sorted Array', 'A', 1],
            ['Team Championship Archive', 'Two Sum Indices', 'B', 2],
        ];

        DB::table('contest_problems')->insert(array_map(fn (array $row) => [
            'contest_id' => SeedLookup::contest($row[0]),
            'question_id' => SeedLookup::question($row[1]),
            'alias' => $row[2],
            'position' => $row[3],
            'points' => 1,
        ], $rows));
    }
}
