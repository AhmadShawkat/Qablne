<?php

namespace App\Models;

use App\Enums\CoachApplicationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CoachApplication extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'motivation',
        'bio',
        'codeforces_url',
        'leetcode_url',
        'github_url',
        'category_ids',
        'status',
        'reviewed_by',
        'reviewed_at',
        'rejection_note',
    ];

    protected $casts = [
        'status' => CoachApplicationStatus::class,
        'category_ids' => 'array',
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

    public function scopePending($query)
    {
        return $query->where('status', CoachApplicationStatus::Pending);
    }

    public function isPending(): bool
    {
        return $this->status === CoachApplicationStatus::Pending;
    }
}
