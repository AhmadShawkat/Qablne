<?php

namespace App\Models;

use App\Enums\QuestionsDifficulty;
use App\Enums\QuestionsType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title','question_type','difficulty','time_limit_ms','memory_limit_mb'])]
class Question extends Model
{

    protected $casts =
    [

        'difficulty'=>QuestionsDifficulty::class,
        'question_type'=>QuestionsType::class,
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withDefault(['name' => 'Admin']);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class);
    }

    public function solvedBy(): HasMany
    {
        return $this->hasMany(UserSolvedQuestion::class);
    }

    public function isSolvedBy($userId): bool
    {
        return $this->solvedBy()->where('user_id', $userId)->exists();
    }

    public function getSolvedCount(): int
    {
        return $this->solvedBy()->count();
    }

//    public function getDifficultyColor(): string
//    {
//        return match ($this->difficulty) {
//            QuestionsDifficulty::Easy => 'green',
//            QuestionsDifficulty::Medium => 'yellow',
//            QuestionsDifficulty::Hard => 'red',
//        };
//    }
//
//    public function getDifficultyBadgeClass(): string
//    {
//        return match ($this->difficulty) {
//            QuestionsDifficulty::Easy => 'badge-success',
//            QuestionsDifficulty::Medium => 'badge-warning',
//            QuestionsDifficulty::Hard => 'badge-danger',
//        };
//    }

    public function scopeByDifficulty($query, QuestionsDifficulty $difficulty)
    {
        return $query->where('difficulty', $difficulty);
    }

    public function scopeByTag($query, $tagId)
    {
        return $query->whereHas('tags', function ($q) use ($tagId) {
            $q->where('tags.id', $tagId);
        });
    }

    public function scopeByCompany($query, $companyId)
    {
        return $query->whereHas('companies', function ($q) use ($companyId) {
            $q->where('companies.id', $companyId);
        });
    }

    public function scopeEasy($query)
    {
        return $query->where('difficulty', QuestionsDifficulty::Easy);
    }

    public function scopeMedium($query)
    {
        return $query->where('difficulty', QuestionsDifficulty::Medium);
    }

    public function scopeHard($query)
    {
        return $query->where('difficulty', QuestionsDifficulty::Hard);
    }

}
