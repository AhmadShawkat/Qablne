<?php

namespace App\Models;

use App\Traits\Filterable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name','website','logo_path'])]
class Company extends Model
{

    use HasFactory,Filterable;

    protected array $filterable = [
        'name',
    ];

    protected array $searchable = [
        'name',
    ];

    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class);
    }

    public function getQuestionCount(): int
    {
        return $this->questions()->count();
    }
}
