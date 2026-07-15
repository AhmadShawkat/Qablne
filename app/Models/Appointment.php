<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['provider_id', 'student_id', 'date', 'start_time', 'end_time', 'status', 'meeting_link', 'notes', 'price_at_booking', 'currency', 'payment_confirmed', 'cancelled_by', 'cancellation_note'])]
class Appointment extends Model
{
    protected $casts = [
        'date' => 'date',
        'start_time' => 'time',
        'end_time' => 'time',
        'status' => AppointmentStatus::class,
        'price_at_booking' => 'float',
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
        return $this->start_time->diffInMinutes($this->end_time);
    }

    public function getDurationHours(): float
    {
        return $this->getDurationMinutes() / 60;
    }

    public function getTotalCost(): float
    {
        return $this->price_at_booking * $this->getDurationHours();
    }

    public function getFormattedTotalCost(): string
    {
        return $this->currency . ' ' . number_format($this->getTotalCost(), 2);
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

    public function confirm($meetingLink): self
    {
        $this->status = AppointmentStatus::Confirmed;
        $this->meeting_link = $meetingLink;
        $this->save();
        return $this;
    }

    public function complete(): self
    {
        $this->status = AppointmentStatus::Completed;
        $this->save();
        return $this;
    }

    public function cancel($cancelledBy, $note = null): self
    {
        $this->status = AppointmentStatus::Cancelled;
        $this->cancelled_by = $cancelledBy;
        $this->cancellation_note = $note;
        $this->save();
        return $this;
    }

    public function confirmPayment(): self
    {
        $this->payment_confirmed = true;
        $this->save();
        return $this;
    }
}
