<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use App\Traits\Filterable;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appointment extends Model
{
    use Filterable, HasFactory;

    protected $fillable = [
        'provider_id', 'student_id', 'date', 'start_time', 'end_time',
        'starts_at', 'ends_at', 'status', 'meeting_link', 'notes',
        'price_at_booking', 'currency',
        'payment_confirmed', 'cancelled_by', 'cancellation_note',
    ];

    protected $casts = [
        'date' => 'date',
        'starts_at' => 'immutable_datetime',
        'ends_at' => 'immutable_datetime',
        'status' => AppointmentStatus::class,
        'price_at_booking' => 'decimal:2',
        'payment_confirmed' => 'boolean',
    ];

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by')->withDefault();
    }

    public function getDurationMinutes(): int
    {
        if ($this->starts_at && $this->ends_at) {
            return (int) $this->starts_at->diffInMinutes($this->ends_at);
        }

        $start = CarbonImmutable::parse($this->start_time);
        $end = CarbonImmutable::parse($this->end_time);

        return $start->diffInMinutes($end);
    }

    public function getDurationHours(): float
    {
        return $this->getDurationMinutes() / 60;
    }

    public function getTotalCost(): float
    {
        return (float) $this->price_at_booking * $this->getDurationHours();
    }

    public function getFormattedTotalCost(): string
    {
        return $this->currency.' '.number_format($this->getTotalCost(), 2);
    }

    public function scopeByProvider($query, $providerId)
    {
        return $query->where('provider_id', $providerId);
    }

    public function scopeByStudent($query, $studentId)
    {
        return $query->where('student_id', $studentId);
    }

    public function scopePending($query)
    {
        return $query->where('status', AppointmentStatus::Pending);
    }

    public function scopeConfirmed($query)
    {
        return $query->where('status', AppointmentStatus::Confirmed);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', AppointmentStatus::Completed);
    }

    public function scopeUpcoming($query)
    {
        return $query->where('date', '>=', now()->toDateString())
            ->where('status', AppointmentStatus::Confirmed)
            ->orderBy('date', 'asc')
            ->orderBy('start_time', 'asc');
    }

    public function scopePast($query)
    {
        return $query->where('date', '<', now()->toDateString());
    }

    public function scopeNeedsPaymentConfirmation($query)
    {
        return $query->where('status', AppointmentStatus::Completed)
            ->where('payment_confirmed', false);
    }
}
