<?php

namespace Database\Seeders\Tables;

use App\Models\Submission;
use Database\Seeders\Support\SeedLookup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SubmissionsTableSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = ['pending', 'running', 'accepted', 'wrong_answer', 'compile_error', 'runtime_error', 'tle', 'mle'];
        $hiddenCase = (int) DB::table('test_cases')
            ->where('question_id', SeedLookup::question('Two Sum Indices'))
            ->where('is_sample', false)
            ->value('id');

        foreach ($statuses as $index => $status) {
            $title = $index % 2 === 0 ? 'Two Sum Indices' : 'First Occurrence in Sorted Array';
            Submission::create([
                'user_id' => SeedLookup::user($index < 5 ? 'student@example.com' : 'student2@example.com'),
                'question_id' => SeedLookup::question($title),
                'language_id' => SeedLookup::language('python'),
                'source_code' => "# Seeded {$status} solution\nprint('demo')",
                'status' => $status,
                'failed_test_case_id' => $status === 'wrong_answer' ? $hiddenCase : null,
                'time_ms' => in_array($status, ['accepted', 'wrong_answer'], true) ? 24 + $index : null,
                'memory_kb' => in_array($status, ['accepted', 'wrong_answer'], true) ? 12000 + $index : null,
                'stderr' => in_array($status, ['compile_error', 'runtime_error'], true) ? "Seeded {$status} diagnostic" : null,
            ]);
        }

        Submission::create([
            'user_id' => SeedLookup::user('student2@example.com'),
            'question_id' => SeedLookup::question('First Occurrence in Sorted Array'),
            'language_id' => SeedLookup::language('cpp'),
            'source_code' => '// Seeded accepted team contest solution',
            'status' => 'accepted',
            'time_ms' => 18,
            'memory_kb' => 10800,
        ]);
    }
}
