<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Provider;
use App\Models\Appointment;
use Illuminate\Database\Eloquent\Factories\Factory;

class AppointmentFactory extends Factory
{
    protected $model = Appointment::class;

    public function definition(): array
    {
        return [
            'provider_id'      => Provider::factory(),
            'student_id'       => User::factory()->state(['role' => 'student']),
            'date'             => $this->faker->dateTimeBetween('now', '+30 days')->format('Y-m-d'),
            'start_time'       => $this->faker->time('H:i'),
            'end_time'         => fn (array $attr) => \Carbon\Carbon::createFromFormat('H:i', $attr['start_time'])->addHour()->format('H:i'),
            'status'           => 'pending',
            'meeting_link'     => null,
            'notes'            => $this->faker->sentence(),
            'price_at_booking' => fn (array $attr) => $attr['provider_id'] ? (Provider::find($attr['provider_id'])->hour_price ?? 50.00) : 50.00,
            'currency'         => fn (array $attr) => $attr['provider_id'] ? (Provider::find($attr['provider_id'])->currency ?? 'USD') : 'USD',
            'payment_confirmed'=> false,
            'cancelled_by'     => null,
            'cancellation_note'=> null,
        ];
    }
}
