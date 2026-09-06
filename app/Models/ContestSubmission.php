<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContestSubmission extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'contest_id',
        'contest_problem_id',
        'submission_id',
        'participant_id',
        'submitted_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
    ];

    public function contest(): BelongsTo
    {
        return $this->belongsTo(Contest::class);
    }

    public function contestProblem(): BelongsTo
    {
        return $this->belongsTo(ContestProblem::class);
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(ContestParticipant::class, 'participant_id');
    }
}
