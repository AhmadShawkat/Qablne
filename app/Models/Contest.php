<?php

namespace App\Models;

use App\Enums\ContestStatus;
use App\Enums\GroupMemberStatus;
use App\Traits\Filterable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contest extends Model
{
    use Filterable, HasFactory;

    protected array $searchable = [
        'title',
        'description',
    ];

    protected $fillable = [
        'title',
        'description',
        'created_by',
        'group_id',
        'starts_at',
        'ends_at',
        'freeze_minutes',
        'allow_virtual',
        'is_team_based',
        'penalty_per_wrong',
        'status',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'freeze_minutes' => 'integer',
        'allow_virtual' => 'boolean',
        'is_team_based' => 'boolean',
        'penalty_per_wrong' => 'integer',
        'status' => ContestStatus::class,
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withDefault(['name' => 'Admin']);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function problems(): HasMany
    {
        return $this->hasMany(ContestProblem::class)->orderBy('position');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(ContestParticipant::class);
    }

    public function isPublished(): bool
    {
        return $this->status === ContestStatus::Published;
    }

    public function hasStarted(): bool
    {
        return now()->gte($this->starts_at);
    }

    public function hasEnded(): bool
    {
        return now()->gte($this->ends_at);
    }

    public function isRunning(): bool
    {
        return $this->hasStarted() && ! $this->hasEnded();
    }

    /**
     * Derived lifecycle state for the API: unpublished contests are 'draft';
     * published ones resolve to upcoming / running / ended by the clock.
     */
    public function derivedState(): string
    {
        if (! $this->isPublished()) {
            return 'draft';
        }
        if (! $this->hasStarted()) {
            return 'upcoming';
        }

        return $this->hasEnded() ? 'ended' : 'running';
    }

    public function freezeStartsAt(): CarbonInterface
    {
        return $this->ends_at->copy()->subMinutes($this->freeze_minutes);
    }

    public function durationMinutes(): int
    {
        return (int) $this->starts_at->diffInMinutes($this->ends_at);
    }

    /**
     * Restrict a query to contests the user may see. Admins see all; the creator
     * always sees their own. A published contest is visible when it is standalone
     * (no group) or when the user is the group's owner or an accepted member —
     * so group-scoped contests stay members-only.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->where('created_by', $user->id)
                ->orWhere(function (Builder $published) use ($user) {
                    $published->where('status', ContestStatus::Published->value)
                        ->where(fn (Builder $scope) => $this->scopeGroupVisible($scope, $user, 'contests'));
                });
        });
    }

    /**
     * A row is group-visible when it has no group, or the user owns the group,
     * or the user is an accepted member of it. Shared shape with Sheet.
     */
    protected function scopeGroupVisible(Builder $query, User $user, string $table): Builder
    {
        return $query->where(function (Builder $q) use ($user, $table) {
            $q->whereNull("{$table}.group_id")
                ->orWhereExists(fn ($sub) => $sub
                    ->selectRaw('1')
                    ->from('group_members')
                    ->whereColumn('group_members.group_id', "{$table}.group_id")
                    ->where('group_members.user_id', $user->id)
                    ->where('group_members.status', GroupMemberStatus::Accepted->value))
                ->orWhereExists(fn ($sub) => $sub
                    ->selectRaw('1')
                    ->from('groups')
                    ->whereColumn('groups.id', "{$table}.group_id")
                    ->where('groups.created_by', $user->id));
        });
    }
}
