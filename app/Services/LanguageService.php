<?php

namespace App\Services;

use App\Models\Language;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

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

    /**
     * @param  array<int, array<string, mixed>>  $runtimes
     * @return Collection<int, Language>
     */
    public function syncInstalledRuntimes(array $runtimes): Collection
    {
        $excluded = config('piston_languages.excluded', []);

        $latestRuntimes = collect($runtimes)
            ->filter(fn (array $runtime) => filled($runtime['language'] ?? null)
                && filled($runtime['version'] ?? null)
                && ! in_array($runtime['language'], $excluded, true))
            ->groupBy('language')
            ->map(fn (Collection $versions) => $versions
                ->sort(fn (array $first, array $second) => version_compare(
                    $second['version'],
                    $first['version']
                ))
                ->first())
            ->values();

        if ($latestRuntimes->isEmpty()) {
            throw new RuntimeException(
                'Piston returned no selectable language runtimes; no database changes were made.'
            );
        }

        return DB::transaction(function () use ($latestRuntimes): Collection {
            $installedLanguages = $latestRuntimes->pluck('language')->all();

            Language::query()
                ->whereNotIn('piston_language', $installedLanguages)
                ->update(['is_active' => false]);

            $synced = $latestRuntimes->map(function (array $runtime): Language {
                $languageName = $runtime['language'];
                $version = $runtime['version'];

                Language::query()
                    ->where('piston_language', $languageName)
                    ->where('version', '!=', $version)
                    ->update(['is_active' => false]);

                $metadata = $this->metadataFor($languageName);

                return Language::query()->updateOrCreate(
                    [
                        'piston_language' => $languageName,
                        'version' => $version,
                    ],
                    [
                        ...$metadata,
                        'applicable_to' => 'both',
                        'is_active' => true,
                    ]
                );
            });

            return $synced
                ->sortBy([
                    ['display_name', 'asc'],
                    ['piston_language', 'asc'],
                ])
                ->values();
        });
    }

    /**
     * @return array{display_name: string, source_file_name: string}
     */
    private function metadataFor(string $language): array
    {
        $metadata = config('piston_languages.metadata', [])[$language] ?? null;

        if (is_array($metadata)
            && Arr::has($metadata, ['display_name', 'source_file_name'])) {
            return Arr::only($metadata, ['display_name', 'source_file_name']);
        }

        return [
            'display_name' => Str::headline($language),
            'source_file_name' => 'main.txt',
        ];
    }
}
