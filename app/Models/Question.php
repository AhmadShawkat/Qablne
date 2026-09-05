<?php

namespace App\Models;

use App\Enums\QuestionsDifficulty;
use App\Enums\QuestionsType;
use App\Traits\Filterable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    use Filterable, HasFactory;

    protected array $filterable = [
        'difficulty',
        'question_type',
    ];

    protected array $searchable = [
        'title',
        'statement',
    ];

    protected $fillable = [
        'title',
        'question_type',
        'statement',
        'constraints',
        'input_format',
        'output_format',
        'schema_sql',
        'is_ordered',
        'time_limit_ms',
        'memory_limit_mb',
        'difficulty',
        'created_by',
    ];

    protected $casts =
        [

            'difficulty' => QuestionsDifficulty::class,
            'question_type' => QuestionsType::class,
            'is_ordered' => 'boolean',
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

    public function testCases(): HasMany
    {
        return $this->hasMany(TestCase::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    public function questionLanguages(): HasMany
    {
        return $this->hasMany(QuestionLanguage::class);
    }
}
