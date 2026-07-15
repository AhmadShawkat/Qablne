<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['provider_id', 'is_recurring', 'day_of_week', 'specific_date', 'start_time', 'end_time'])]
class ProviderAvailability extends Model
{
    protected $casts = [
        'is_recurring' => 'boolean',
        'start_time' => 'time',
        'end_time' => 'time',
        'specific_date' => 'date',
    ];

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function getDayName(): string
    {
        $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        return $days[$this->day_of_week] ?? 'Invalid';
    }

    public function isRecurring(): bool
    {
        return $this->is_recurring === true;
    }

    public function isOneTime(): bool
    {
        return $this->is_recurring === false;
    }

    public function getDurationMinutes(): int
    {
        return $this->start_time->diffInMinutes($this->end_time);
    }

    public function getDurationHours(): float
    {
        return $this->getDurationMinutes() / 60;
    }

    public function scopeRecurring($query)
    {
        return $query->where('is_recurring', true);
    }

    public function scopeOneTime($query)
    {
        return $query->where('is_recurring', false);
    }

    public function scopeForDayOfWeek($query, $day)
    {
        return $query->where('day_of_week', $day);
    }

    public function scopeFuture($query)
    {
        return $query->where('is_recurring', false)
            ->where('specific_date', '>=', now()->toDateString());
    }
}
