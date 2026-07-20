<?php

namespace Database\Factories;

use App\Models\Provider;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProviderFactory extends Factory
{
    protected $model = Provider::class;

    public function definition(): array
    {
        return [
            'user_id'          => User::factory()->state(['role' => 'provider']),
            'hour_price'       => $this->faker->randomFloat(2, 20, 200),
            'currency'         => $this->faker->randomElement(['USD', 'EUR', 'ILS', 'EGP']),
            'phone_number'     => $this->faker->numerify('#########'),
            'years_experience' => $this->faker->numberBetween(1, 20),
            'is_active'        => true,
        ];
    }
}
