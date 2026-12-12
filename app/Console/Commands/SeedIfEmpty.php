<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Seeds the demo data only when the database has no users yet, so a
 * redeploy on a hosting platform never wipes data entered since.
 */
class SeedIfEmpty extends Command
{
    protected $signature = 'app:seed-if-empty';

    protected $description = 'Run the demo seeder only if the users table is empty';

    public function handle(): int
    {
        if (User::query()->exists()) {
            $this->info('Users already exist: seeding skipped.');

            return self::SUCCESS;
        }

        return $this->call('db:seed', ['--force' => true]);
    }
}
