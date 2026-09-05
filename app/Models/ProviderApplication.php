<?php

namespace App\Models;

use App\Enums\ProviderApplicationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProviderApplication extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'country_id',
        'phone_number',
        'headline',
        'biography',
        'hour_price',
        'currency',
        'timezone',
        'years_experience',
        'is_active',
        'category_ids',
        'status',
        'reviewed_by',
        'reviewed_at',
        'rejection_note',
    ];

    protected $casts = [
        'status' => ProviderApplicationStatus::class,
        'category_ids' => 'array',
        'hour_price' => 'decimal:2',
        'years_experience' => 'integer',
        'is_active' => 'boolean',
        'reviewed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', ProviderApplicationStatus::Pending);
    }

    public function isPending(): bool
    {
        return $this->status === ProviderApplicationStatus::Pending;
    }
}
