<?php

namespace App\Models;

use App\Traits\Filterable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['country_id', 'phone_number', 'headline', 'hour_price', 'currency', 'timezone', 'years_experience', 'is_active'])]
class Provider extends Model
{
    use Filterable, HasFactory, SoftDeletes;

    protected $casts = [
        'is_active' => 'boolean',
        'currency' => 'string',
        'years_experience' => 'integer',
        'hour_price' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class)->withDefault([
            'name' => 'Not specified',
            'iso_code' => 'XX',
            'dial_code' => '+000',
        ]);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function availabilities(): HasMany
    {
        return $this->hasMany(ProviderAvailability::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProviderReview::class);
    }

    public function getFullPhoneNumber(): string
    {
        if (! $this->phone_number) {
            return '';
        }
        $dial_code = $this->country?->dial_code ?? '+000';

        return $dial_code.$this->phone_number;
    }

    public function getFormattedPrice(): string
    {
        return $this->currency.' '.number_format($this->hour_price, 2);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByCategory($query, $categoryId)
    {
        return $query->whereHas('categories', function ($q) use ($categoryId) {
            $q->where('categories.id', $categoryId);
        });
    }

    public function scopeByCountry($query, $countryId)
    {
        return $query->where('country_id', $countryId);
    }

    public function scopeByPriceRange($query, $minPrice, $maxPrice)
    {
        return $query->whereBetween('hour_price', [$minPrice, $maxPrice]);
    }
}
