<?php

namespace App\Models;

use App\Traits\Filterable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TestCase extends Model
{
    use HasFactory,Filterable;

    public $timestamps = false;

    protected $fillable = [
        'question_id',
        'input',
        'expected_output',
        'expected_result',
        'is_sample',
    ];

    protected $casts = [
        'expected_result' => 'array',
        'is_sample'       => 'boolean',
    ];

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class, 'failed_test_case_id');
    }

    public function scopeSample($query)
    {
        return $query->where('is_sample', true);
    }

    public function scopeHidden($query)
    {
        return $query->where('is_sample', false);
    }
}
