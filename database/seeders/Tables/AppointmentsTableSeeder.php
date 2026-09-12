<?php

namespace Database\Seeders\Tables;

use App\Models\Appointment;
use Carbon\CarbonImmutable;
use Database\Seeders\Support\SeedLookup;
use Illuminate\Database\Seeder;

class AppointmentsTableSeeder extends Seeder
{
    public function run(): void
    {
        $states = [
            ['pending', 3, false, null],
            ['confirmed', 5, false, null],
            ['cancelled', 7, false, 'student@example.com'],
            ['completed', -3, true, null],
            ['no_show', -1, false, null],
        ];

        foreach ($states as $index => [$status, $dayOffset, $paid, $cancellerEmail]) {
            $providerEmail = $index % 2 === 0 ? 'provider@example.com' : 'provider.coach@example.com';
            $studentEmail = $index < 3 ? 'student@example.com' : 'student2@example.com';
            $startsAt = CarbonImmutable::now('UTC')->addDays($dayOffset)->setTime(10 + $index, 0);
            $endsAt = $startsAt->addMinutes($index === 1 ? 30 : 60);

            Appointment::create([
                'provider_id' => SeedLookup::provider($providerEmail),
                'student_id' => SeedLookup::user($studentEmail),
                'date' => $startsAt->toDateString(),
                'start_time' => $startsAt->format('H:i:s'),
                'end_time' => $endsAt->format('H:i:s'),
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => $status,
                'meeting_link' => in_array($status, ['confirmed', 'completed'], true) ? 'https://meet.example.com/qablne-demo' : null,
                'notes' => "Seeded {$status} interview appointment.",
                'price_at_booking' => $providerEmail === 'provider@example.com' ? 45 : 70,
                'currency' => 'USD',
                'payment_confirmed' => $paid,
                'cancelled_by' => $cancellerEmail ? SeedLookup::user($cancellerEmail) : null,
                'cancellation_note' => $status === 'cancelled' ? 'Student schedule changed.' : null,
            ]);
        }
    }
}
