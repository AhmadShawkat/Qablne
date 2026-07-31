<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\Provider;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

class AppointmentFactory extends Factory
{
    protected $model = Appointment::class;

    public function definition(): array
    {
        $startsAt = CarbonImmutable::instance(
            $this->faker->dateTimeBetween('+1 day', '+30 days')
        )->utc()->startOfHour();

        return [
            'provider_id' => Provider::factory(),
            'student_id' => User::factory()->state(['role' => 'student']),
            'date' => $startsAt->format('Y-m-d'),
            'start_time' => $startsAt->format('H:i:s'),
            'end_time' => $startsAt->addHour()->format('H:i:s'),
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->addHour(),
            'status' => 'pending',
            'meeting_link' => null,
            'notes' => $this->faker->sentence(),
            'price_at_booking' => fn (array $attr) => $attr['provider_id'] ? (Provider::find($attr['provider_id'])->hour_price ?? 50.00) : 50.00,
            'currency' => fn (array $attr) => $attr['provider_id'] ? (Provider::find($attr['provider_id'])->currency ?? 'USD') : 'USD',
            'payment_confirmed' => false,
            'cancelled_by' => null,
            'cancellation_note' => null,
        ];
    }
}
