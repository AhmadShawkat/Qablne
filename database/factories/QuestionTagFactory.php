<?php

namespace Database\Factories;

use App\Models\QuestionTag;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\QuestionTag>
 */
class QuestionTagFactory extends Factory
{
    protected $model = QuestionTag::class;

    public function definition(): array
    {
        return [
            'question_id' => \App\Models\Question::factory(),
            'tag_id'      => \App\Models\Tag::factory(),
        ];
    }
}
