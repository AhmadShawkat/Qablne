<?php

namespace App\Models;

use App\Enums\ApplicableTo;
use App\Traits\Filterable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Language extends Model
{

    use Filterable, HasFactory;

    protected $table = 'languages';

    protected $fillable = [
        'piston_language',
        'display_name',
        'version',
        'source_file_name',
        'applicable_to',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'applicable_to' => ApplicableTo::class,
    ];

    public function questionLanguages(): HasMany
    {
        return $this->hasMany(QuestionLanguage::class);
    }

}
