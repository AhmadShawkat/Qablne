<?php

namespace App\Models;

use App\Traits\Filterable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSolvedQuestion extends Model
{
    use HasFactory, Filterable;

    protected $table = 'user_solved_questions';

    protected $fillable = ['user_id', 'question_id', 'submission_id'];

    protected $casts = [
        'solved_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function getDaysSinceSolved(): int
    {
        return now()->diffInDays($this->solved_at);
    }
}
