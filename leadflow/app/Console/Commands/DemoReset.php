<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\User;
use App\Support\Demo;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Command;

class DemoReset extends Command
{
    protected $signature = 'demo:reset
        {--if-empty : Only seed when there are no users yet (first boot); never wipes}
        {--force : Do not ask for confirmation}';

    protected $description = 'Wipe the database and re-seed the demo data (DEMO_MODE only)';

    public function handle(): int
    {
        // The wipe below drops every table, so it must never run on a real site.
        if (! Demo::enabled()) {
            $this->error('DEMO_MODE is off. Refusing to wipe the database.');

            return self::FAILURE;
        }

        if ($this->option('if-empty')) {
            // Skip only when BOTH halves exist. The two seeders are separate transactions, so a
            // failed first boot can leave users without customers; the seeders are idempotent
            // (they never add a second batch), so re-running them just completes the demo.
            if (User::query()->exists() && Customer::withTrashed()->exists()) {
                $this->info('Demo data already present. Nothing to do.');

                return self::SUCCESS;
            }

            $this->call('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]);

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm('This DELETES ALL DATA and re-seeds the demo. Continue?')) {
            return self::FAILURE;
        }

        $this->call('migrate:fresh', ['--force' => true]);
        $this->call('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]);

        $this->info('Demo data reset. Login: '.config('demo.email'));

        return self::SUCCESS;
    }
}
