<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database: the permission catalogue everywhere, demo data locally.
     */
    public function run(): void
    {
        $this->call(PermissionCatalogueSeeder::class);

        if (app()->isLocal() || app()->runningUnitTests()) {
            $this->call(DemoSeeder::class);
        }
    }
}
