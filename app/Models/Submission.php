<?php

namespace App\Models;

use App\Enums\SubmissionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Submission extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'question_id',
        'language_id',
        'source_code',
        'status',
        'failed_test_case_id',
        'time_ms',
        'memory_kb',
        'stderr',
    ];

    protected $casts = [
        'status' => SubmissionStatus::class,
    ];

    public $timestamps = false; // schema only has created_at, no updated_at

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function language(): BelongsTo
    {
        return $this->belongsTo(Language::class);
    }

    public function failedTestCase(): BelongsTo
    {
        return $this->belongsTo(TestCase::class, 'failed_test_case_id');
    }

    public function isAccepted(): bool
    {
        return $this->status === SubmissionStatus::Accepted;
    }

    public function scopeAccepted($query)
    {
        return $query->where('status', SubmissionStatus::Accepted);
    }

    public function scopeForQuestion($query, int $questionId)
    {
        return $query->where('question_id', $questionId);
    }
}
