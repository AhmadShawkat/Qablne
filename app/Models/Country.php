<?php

namespace App\Models;

use App\Traits\Filterable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name','iso_code','dial_code'])]
class Country extends Model
{
    use Filterable;

    protected array $filterable = [
        'name',
    ];

    protected array $searchable = [
        'name',
    ];

    public function providers(): HasMany
    {
        return $this->hasMany(Provider::class);
    }

    public function getFlagEmoji(): string
    {
        return implode('', array_map(function ($char) {
            return chr(0x1F1E6 + ord($char) - ord('A'));
        }, str_split($this->iso_code)));
    }

    public function getFormattedName(): string
    {
        return $this->getFlagEmoji() . ' ' . $this->name;
    }
}
