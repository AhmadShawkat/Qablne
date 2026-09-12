<?php

namespace App\Models;

use App\Enums\GroupJoinPolicy;
use App\Enums\GroupMemberStatus;
use App\Enums\QuestionVisibility;
use App\Traits\Filterable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Group extends Model
{
    use Filterable, HasFactory;

    protected array $searchable = [
        'name',
        'description',
    ];

    protected $fillable = [
        'name',
        'description',
        'created_by',
        'visibility',
        'join_policy',
        'registration_opens_at',
        'registration_closes_at',
    ];

    protected $casts = [
        'visibility' => QuestionVisibility::class,
        'join_policy' => GroupJoinPolicy::class,
        'registration_opens_at' => 'datetime',
        'registration_closes_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Group $group): void {
            $group->invite_token ??= Str::random(48);
        });

        static::saving(function (Group $group): void {
            $group->join_policy = $group->visibility === QuestionVisibility::Private
                ? GroupJoinPolicy::ApprovalRequired
                : GroupJoinPolicy::Open;
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withDefault(['name' => 'Admin']);
    }

    public function members(): HasMany
    {
        return $this->hasMany(GroupMember::class);
    }

    public function isOpen(): bool
    {
        return $this->join_policy === GroupJoinPolicy::Open;
    }

    /**
     * Whether the registration window is currently open. Null bounds are
     * treated as unbounded (no lower / upper limit).
     */
    public function registrationOpen(): bool
    {
        $now = now();

        if ($this->registration_opens_at !== null && $now->lt($this->registration_opens_at)) {
            return false;
        }

        if ($this->registration_closes_at !== null && $now->gt($this->registration_closes_at)) {
            return false;
        }

        return true;
    }

    public function hasAcceptedMember(User $user): bool
    {
        return $this->members()
            ->where('user_id', $user->id)
            ->where('status', GroupMemberStatus::Accepted->value)
            ->exists();
    }

    /**
     * Restrict a query to groups the given user may see: admins see all;
     * everyone else sees public groups, their own, plus any where they hold an
     * accepted membership.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->where('visibility', QuestionVisibility::Public->value)
                ->orWhere('created_by', $user->id)
                ->orWhereExists(fn ($sub) => $sub
                    ->selectRaw('1')
                    ->from('group_members')
                    ->whereColumn('group_members.group_id', 'groups.id')
                    ->where('group_members.user_id', $user->id)
                    ->where('group_members.status', GroupMemberStatus::Accepted->value));
        });
    }
}
