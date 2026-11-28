<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $word = fake()->unique()->word();

        return [
            'name_ar' => "فئة {$word}",
            'name_en' => ucfirst($word),
            'installments_allowed' => true,
            'cash_allowed' => true,
            'is_active' => true,
        ];
    }

    public function cashOnly(): static
    {
        return $this->state(['installments_allowed' => false, 'cash_allowed' => true]);
    }

    public function installmentOnly(): static
    {
        return $this->state(['installments_allowed' => true, 'cash_allowed' => false]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
