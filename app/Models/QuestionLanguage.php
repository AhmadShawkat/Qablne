<?php

namespace App\Models;

use App\Traits\Filterable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuestionLanguage extends Model
{
    use Filterable;

    protected $table = 'question_language';

    protected $fillable = [
        'question_id',
        'language_id',
        'driver_code',
        'starter_code',
    ];

    public function language(): BelongsTo
    {
        return $this->belongsTo(Language::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
