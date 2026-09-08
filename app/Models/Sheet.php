<?php

namespace App\Models;

use App\Enums\GroupMemberStatus;
use App\Enums\QuestionVisibility;
use App\Traits\Filterable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Sheet extends Model
{
    use Filterable, HasFactory;

    protected array $searchable = [
        'title',
        'description',
    ];

    protected $fillable = [
        'title',
        'description',
        'visibility',
        'created_by',
        'group_id',
    ];

    protected $casts = [
        'visibility' => QuestionVisibility::class,
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withDefault(['name' => 'Admin']);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'sheet_question')
            ->withPivot('position')
            ->orderBy('sheet_question.position');
    }

    /**
     * Restrict a query to sheets the given user may see: admins see all; the
     * creator always sees their own. A public sheet is visible when it is
     * standalone (no group) or the user owns / is an accepted member of the
     * group — so group-scoped sheets stay members-only.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->where('created_by', $user->id)
                ->orWhere(function (Builder $public) use ($user) {
                    $public->where('visibility', QuestionVisibility::Public->value)
                        ->where(fn (Builder $scope) => $this->scopeGroupVisible($scope, $user, 'sheets'));
                });
        });
    }

    /**
     * A row is group-visible when it has no group, or the user owns the group,
     * or the user is an accepted member of it. Shared shape with Contest.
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
