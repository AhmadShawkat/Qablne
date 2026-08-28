<?php

namespace App\Services;

use App\Models\Language;
use Illuminate\Support\Collection;

class LanguageService extends BaseService
{
    protected string $model = Language::class;

    /**
     * @return Collection<int, Language>
     */
    public function getLatestActive(): Collection
    {
        return $this->query()
            ->where('is_active', true)
            ->get()
            ->groupBy('piston_language')
            ->map(fn (Collection $versions) => $versions
                ->sort(function (Language $first, Language $second): int {
                    $versionComparison = version_compare(
                        $second->version,
                        $first->version
                    );

                    return $versionComparison !== 0
                        ? $versionComparison
                        : $second->id <=> $first->id;
                })
                ->first())
            ->sortBy([
                ['display_name', 'asc'],
                ['piston_language', 'asc'],
            ])
            ->values();
    }

    /**
     * @param  array<int, string>  $values
     * @return Collection<int, Language>
     */
    public function resolveLatestActive(array $values): Collection
    {
        $languages = $this->getLatestActive()->keyBy('piston_language');

        return collect($values)
            ->map(fn (string $value) => $languages->get($value))
            ->filter()
            ->values();
    }
}
