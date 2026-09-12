<?php

namespace Database\Seeders\Tables;

use Database\Seeders\Support\SeedLookup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SheetQuestionTableSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['Interview Essentials', 'Two Sum Indices', 1],
            ['Interview Essentials', 'First Occurrence in Sorted Array', 2],
            ['Coach Private Draft', 'Shortest Path in an Unweighted Graph', 1],
            ['Community Weekly Practice', 'First Occurrence in Sorted Array', 1],
            ['Community Weekly Practice', 'Shortest Path in an Unweighted Graph', 2],
        ];

        DB::table('sheet_question')->insert(array_map(fn (array $row) => [
            'sheet_id' => SeedLookup::id('sheets', 'title', $row[0]),
            'question_id' => SeedLookup::question($row[1]),
            'position' => $row[2],
        ], $rows));
    }
}
