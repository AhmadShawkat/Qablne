<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'question_id'])]
class UserSolvedQuestion extends Model
{
    protected $table = 'user_solved_questions';
    public $incrementing = false;
    public $timestamps = false;

    protected $casts = [
        'solved_at' => 'datetime',
    ];

    protected function setKeysForSaveQuery($query)
    {
        return $query->where('user_id', $this->user_id)
            ->where('question_id', $this->question_id);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function getDaysSinceSolved(): int
    {
        return now()->diffInDays($this->solved_at);
    }

}
