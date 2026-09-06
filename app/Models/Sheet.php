<?php

namespace App\Models;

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
    ];

    protected $casts = [
        'visibility' => QuestionVisibility::class,
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withDefault(['name' => 'Admin']);
    }

    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'sheet_question')
            ->withPivot('position')
            ->orderBy('sheet_question.position');
    }

    /**
     * Restrict a query to sheets the given user may see: admins see all;
     * everyone else sees public sheets plus their own (any visibility).
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->where('visibility', QuestionVisibility::Public->value)
                ->orWhere('created_by', $user->id);
        });
    }
}
