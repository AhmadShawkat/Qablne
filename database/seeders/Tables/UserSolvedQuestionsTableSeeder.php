<?php

namespace Database\Seeders\Tables;

use Database\Seeders\Support\SeedLookup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UserSolvedQuestionsTableSeeder extends Seeder
{
    public function run(): void
    {
        $studentOne = SeedLookup::user('student@example.com');
        $studentTwo = SeedLookup::user('student2@example.com');
        $firstQuestion = SeedLookup::question('Two Sum Indices');
        $secondQuestion = SeedLookup::question('First Occurrence in Sorted Array');
        $now = now();

        DB::table('user_solved_questions')->insert([
            [
                'user_id' => $studentOne,
                'question_id' => $firstQuestion,
                'submission_id' => DB::table('submissions')->where('user_id', $studentOne)->where('question_id', $firstQuestion)->where('status', 'accepted')->value('id'),
                'solved_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'user_id' => $studentTwo,
                'question_id' => $secondQuestion,
                'submission_id' => DB::table('submissions')->where('user_id', $studentTwo)->where('question_id', $secondQuestion)->where('status', 'accepted')->value('id'),
                'solved_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }
}
