<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class InitializeApplication extends Command
{
    protected $signature = 'app:initialize {--seed : Run idempotent database seeders after migrations}';

    protected $description = 'Run safe database migrations and optionally seed initial DJAM data';

    public function handle(): int
    {
        $this->info('Running database migrations...');
        $this->call('migrate', ['--force' => true]);

        if ($this->option('seed')) {
            $this->info('Running idempotent database seeders...');
            $this->call('db:seed', ['--force' => true]);
        }

        $this->info('Initialization complete.');

        return self::SUCCESS;
    }
}
