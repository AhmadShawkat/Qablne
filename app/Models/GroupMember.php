<?php

namespace App\Models;

use App\Enums\GroupMemberStatus;
use App\Enums\GroupMemberType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GroupMember extends Model
{
    use HasFactory;

    protected $fillable = [
        'group_id',
        'user_id',
        'status',
        'type',
        'invited_by',
        'reviewed_by',
        'reviewed_at',
        'rejection_note',
    ];

    protected $casts = [
        'status' => GroupMemberStatus::class,
        'type' => GroupMemberType::class,
        'reviewed_at' => 'datetime',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function isJoinRequest(): bool
    {
        return $this->type === GroupMemberType::JoinRequest;
    }

    public function isInvitation(): bool
    {
        return $this->type === GroupMemberType::Invitation;
    }

    public function scopePending($query)
    {
        return $query->where('status', GroupMemberStatus::Pending);
    }

    public function isPending(): bool
    {
        return $this->status === GroupMemberStatus::Pending;
    }
}
