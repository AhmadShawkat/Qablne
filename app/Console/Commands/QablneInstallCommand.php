<?php

namespace App\Console\Commands;

use Database\Seeders\Tables\UsersTableSeeder;
use Illuminate\Console\Command;

class QablneInstallCommand extends Command
{
    protected $signature = 'qablne:install
                            {--force : Skip confirmation and allow installation in production}';

    protected $description = 'Freshly migrate Qablne and seed a complete connected demo dataset';

    public function handle(): int
    {
        if ($this->laravel->environment('production') && ! $this->option('force')) {
            $this->error('Qablne installation is blocked in production unless --force is supplied.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm(
            'This will drop every database table and replace all data. Continue?',
        )) {
            $this->warn('Installation cancelled; the database was not changed.');

            return self::FAILURE;
        }

        $result = $this->call('migrate:fresh', [
            '--seed' => true,
            '--force' => true,
        ]);

        if ($result !== self::SUCCESS) {
            $this->error('Qablne installation failed. Review the migration output above.');

            return self::FAILURE;
        }

        $this->newLine();
        $this->info('Qablne installed successfully. Demo password: '.UsersTableSeeder::PASSWORD);
        $this->table(['Account', 'Email'], [
            ['Admin', 'qablne@gmail.com'],
            ['Student', 'student@example.com'],
            ['Provider', 'provider@example.com'],
            ['Provider + coach', 'provider.coach@example.com'],
            ['Coach', 'coach@example.com'],
        ]);

        return self::SUCCESS;
    }
}
