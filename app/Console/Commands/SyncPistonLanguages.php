<?php

namespace App\Console\Commands;

use App\Services\LanguageService;
use App\Services\PistonService;
use Illuminate\Console\Command;
use Throwable;

class SyncPistonLanguages extends Command
{
    protected $signature = 'languages:sync';

    protected $description = 'Synchronize the latest installed Piston language runtimes';

    public function handle(
        PistonService $pistonService,
        LanguageService $languageService
    ): int {
        try {
            $languages = $languageService->syncInstalledRuntimes(
                $pistonService->getLanguages()
            );
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Synchronized {$languages->count()} latest Piston languages.");

        return self::SUCCESS;
    }
}
