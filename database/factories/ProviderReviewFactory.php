<?php

namespace Database\Factories;

use App\Models\Provider;
use App\Models\ProviderReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProviderReviewFactory extends Factory
{
    protected $model = ProviderReview::class;

    public function definition(): array
    {
        return [
            'provider_id' => Provider::factory(),
            'user_id' => User::factory()->state(['role' => 'user']),
            'rating' => $this->faker->numberBetween(1, 5),
            'comment' => $this->faker->sentence(),
        ];
    }
}
