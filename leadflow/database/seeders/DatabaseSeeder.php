<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** "php artisan db:seed" runs this; it only decides which seeders to call. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([DemoSeeder::class, CustomerDemoSeeder::class]);
    }
}
