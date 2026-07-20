<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompanyQuestion extends Model
{
    use HasFactory;

    protected $table = 'company_question';

    protected $fillable = ['company_id', 'question_id'];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function question()
    {
        return $this->belongsTo(Question::class);
    }
}
