<?php

namespace Database\Factories;

use App\Models\Provider;
use App\Models\ProviderAvailability;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProviderAvailabilityFactory extends Factory
{
    protected $model = ProviderAvailability::class;

    public function definition(): array
    {
        return [
            'provider_id'    => Provider::factory(),
            'is_recurring'   => true,
            'day_of_week'    => $this->faker->numberBetween(0, 6),
            'specific_date'  => null,
            'start_time'     => $this->faker->time('H:i'),
            'end_time'       => $this->faker->time('H:i'),
        ];
    }

    public function oneTime(): static
    {
        return $this->state([
            'is_recurring'   => false,
            'day_of_week'    => null,
            'specific_date'  => $this->faker->date(),
        ]);
    }
}
