<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyQuestion extends Model
{
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function question()
    {
        return $this->belongsTo(Question::class);
    }
}
