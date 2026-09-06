<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContestProblem extends Model
{
    use HasFactory;

    public $timestamps = false; // contest_problems has no timestamp columns

    protected $fillable = [
        'contest_id',
        'question_id',
        'alias',
        'position',
        'points',
    ];

    protected $casts = [
        'position' => 'integer',
        'points' => 'integer',
    ];

    public function contest(): BelongsTo
    {
        return $this->belongsTo(Contest::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
