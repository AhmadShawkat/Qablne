<?php

namespace App\Models;

use App\Enums\ContestParticipantType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContestParticipant extends Model
{
    use HasFactory;

    protected $fillable = [
        'contest_id',
        'user_id',
        'team_id',
        'type',
        'virtual_started_at',
    ];

    protected $casts = [
        'type' => ContestParticipantType::class,
        'virtual_started_at' => 'datetime',
    ];

    public function contest(): BelongsTo
    {
        return $this->belongsTo(Contest::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(ContestTeam::class, 'team_id');
    }
}
