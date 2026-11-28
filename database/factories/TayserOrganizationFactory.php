<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\TayserOrganization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TayserOrganization>
 */
class TayserOrganizationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['name' => 'تيسير'];
    }
}
