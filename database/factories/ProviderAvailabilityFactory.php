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
        $start = $this->faker->dateTimeBetween('06:00', '14:00');
        $end = (clone $start)->modify('+'.$this->faker->numberBetween(1, 6).' hours');

        return [
            'provider_id' => Provider::factory(),
            'is_recurring' => true,
            'day_of_week' => $this->faker->numberBetween(0, 6),
            'specific_date' => null,
            'start_time' => $start->format('H:i:s'),
            'end_time' => $end->format('H:i:s'),
            'slot_duration_minutes' => 60,
        ];
    }

    public function oneTime(): static
    {
        return $this->state([
            'is_recurring' => false,
            'day_of_week' => null,
            'specific_date' => $this->faker->date(),
        ]);
    }
}
