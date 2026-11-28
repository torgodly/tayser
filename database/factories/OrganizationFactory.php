<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Organizations\OrganizationType;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Registry rows are normally created by the concrete organization; this exists for completeness.
 *
 * @extends Factory<Organization>
 */
class OrganizationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['type' => OrganizationType::Merchant];
    }
}
