<?php

namespace Database\Factories;

use App\Models\Question;
use App\Models\Tutorial;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TutorialFactory extends Factory
{
    protected $model = Tutorial::class;

    public function definition(): array
    {
        return [
            'question_id' => Question::factory(),
            'body' => $this->faker->paragraphs(3, true),
            'video_urls' => [
                ['url' => 'https://youtube.com/watch?v='.$this->faker->lexify('???????'), 'title' => 'Walkthrough'],
            ],
            'created_by' => User::factory(),
        ];
    }
}
