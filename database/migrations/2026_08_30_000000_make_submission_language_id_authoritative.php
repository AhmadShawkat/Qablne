<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasLegacyLanguage = Schema::hasColumn('submissions', 'language');
        $hasLegacyVersion = Schema::hasColumn('submissions', 'language_version');

        if (! Schema::hasColumn('submissions', 'language_id')) {
            throw new RuntimeException(
                'Cannot migrate legacy submissions because submissions.language_id is missing.'
            );
        }

        $this->backfillLanguageIds($hasLegacyLanguage, $hasLegacyVersion);

        $unmappedIds = DB::table('submissions')
            ->whereNull('language_id')
            ->orderBy('id')
            ->limit(20)
            ->pluck('id')
            ->all();

        if ($unmappedIds !== []) {
            throw new RuntimeException(
                'Cannot safely map legacy submissions to languages. Unmapped submission IDs: '
                .implode(', ', $unmappedIds)
            );
        }

        $languageIdColumn = collect(Schema::getColumns('submissions'))
            ->firstWhere('name', 'language_id');
        $languageForeignKey = $this->languageForeignKey();
        $deleteAction = strtolower((string) ($languageForeignKey['on_delete'] ?? ''));
        $hasRestrictiveForeignKey = in_array($deleteAction, ['restrict', 'no action'], true);

        if (($languageIdColumn['nullable'] ?? true) || ! $hasRestrictiveForeignKey) {
            $this->dropLanguageForeignKey($languageForeignKey);

            if ($languageIdColumn['nullable'] ?? true) {
                Schema::table('submissions', function (Blueprint $table) {
                    $table->unsignedBigInteger('language_id')->nullable(false)->change();
                });
            }

            Schema::table('submissions', function (Blueprint $table) {
                $table->foreign('language_id')
                    ->references('id')
                    ->on('languages')
                    ->restrictOnDelete();
            });
        }

        $legacyColumns = array_values(array_filter([
            Schema::hasColumn('submissions', 'language') ? 'language' : null,
            Schema::hasColumn('submissions', 'language_version') ? 'language_version' : null,
        ]));

        if ($legacyColumns !== []) {
            Schema::table('submissions', function (Blueprint $table) use ($legacyColumns) {
                $table->dropColumn($legacyColumns);
            });
        }
    }

    public function down(): void
    {
        // This cleanup is intentionally forward-only. Recreating duplicated language
        // strings would restore the schema defect and make language_id non-authoritative.
    }

    private function backfillLanguageIds(bool $hasLegacyLanguage, bool $hasLegacyVersion): void
    {
        if (! $hasLegacyLanguage) {
            return;
        }

        $columns = ['id', 'language'];

        if ($hasLegacyVersion) {
            $columns[] = 'language_version';
        }

        DB::table('submissions')
            ->select($columns)
            ->whereNull('language_id')
            ->orderBy('id')
            ->chunkById(100, function ($submissions) use ($hasLegacyVersion) {
                foreach ($submissions as $submission) {
                    $languages = DB::table('languages')
                        ->where('piston_language', $submission->language)
                        ->when(
                            $hasLegacyVersion,
                            fn ($query) => $query->where('version', $submission->language_version)
                        )
                        ->pluck('id');

                    if ($languages->count() !== 1) {
                        continue;
                    }

                    DB::table('submissions')
                        ->where('id', $submission->id)
                        ->whereNull('language_id')
                        ->update(['language_id' => $languages->first()]);
                }
            });
    }

    /**
     * @return array<string, mixed>|null
     */
    private function languageForeignKey(): ?array
    {
        return collect(Schema::getForeignKeys('submissions'))
            ->first(function (array $foreignKey): bool {
                return ($foreignKey['columns'] ?? []) === ['language_id'];
            });
    }

    /**
     * @param  array<string, mixed>|null  $foreignKey
     */
    private function dropLanguageForeignKey(?array $foreignKey): void
    {
        if ($foreignKey === null) {
            return;
        }

        Schema::table('submissions', function (Blueprint $table) use ($foreignKey) {
            $table->dropForeign($foreignKey['name']);
        });
    }
};
