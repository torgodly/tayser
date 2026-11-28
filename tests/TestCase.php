<?php

declare(strict_types=1);

namespace Tests;

use Database\Seeders\PermissionCatalogueSeeder;
use Illuminate\Foundation\Testing\Attributes\Seeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/**
 * The permission catalogue is reference data present in every environment, so the test database
 * gets it once, together with the migrations (RefreshDatabase), not per test.
 */
#[Seeder(PermissionCatalogueSeeder::class)]
abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Feature tests assert Inertia props, not built assets.
        $this->withoutVite();
    }
}
