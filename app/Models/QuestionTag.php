<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuestionTag extends Model
{

    public function question()
    {
        return $this->belongsTo(Question::class);
    }

    public function tag()
    {
        return $this->belongsTo(Tag::class);
    }
}
