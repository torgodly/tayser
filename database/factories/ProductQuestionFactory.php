<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Catalog\ProductQuestionStatus;
use App\Models\Product;
use App\Models\ProductQuestion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * The asker is a customer (a Shopper) from the Customers domain: pass one with
 * `->for($customer, 'asker')`. Without one, a placeholder user row fills the morph.
 *
 * @extends Factory<ProductQuestion>
 */
class ProductQuestionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'asker_type' => 'user',
            'asker_id' => User::factory(),
            'asker_display_name' => 'سالم و.',
            'question' => 'هل الجهاز يدعم شريحتين؟',
            'status' => ProductQuestionStatus::Unanswered,
        ];
    }

    public function answered(string $answer = 'نعم، يدعم شريحتين.'): static
    {
        return $this->state(['answer' => $answer, 'answered_at' => now(), 'status' => ProductQuestionStatus::Published]);
    }

    public function hidden(string $reason = 'سؤال عن طلب محدد'): static
    {
        return $this->state(['status' => ProductQuestionStatus::Hidden, 'hidden_reason' => $reason, 'hidden_at' => now()]);
    }
}
