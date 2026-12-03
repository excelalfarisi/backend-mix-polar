<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Seed only safe, local/testing demo records. Production data is never modified here. */
    public function run(): void
    {
        if (app()->environment('local', 'testing')) {
            $this->call(PolarFreelanceEcosystemSeeder::class);
        }
    }
}
