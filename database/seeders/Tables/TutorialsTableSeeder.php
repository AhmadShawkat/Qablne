<?php

namespace Database\Seeders\Tables;

use App\Models\Question;
use App\Models\Tutorial;
use Illuminate\Database\Seeder;

class TutorialsTableSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Question::all() as $question) {
            Tutorial::create([
                'question_id' => $question->id,
                'body' => "## Approach\n\nThis seeded tutorial explains the intended solution, complexity, and common edge cases for **{$question->title}**.",
                'video_urls' => [['url' => 'https://www.youtube.com/watch?v=qablne-demo', 'title' => 'Demo walkthrough']],
                'created_by' => $question->created_by,
            ]);
        }
    }
}
