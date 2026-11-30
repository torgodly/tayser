<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Models\Product;
use App\Models\ProductQuestion;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The answered questions on a product page (MW-10.2), newest first: the question, the asker's
 * abbreviated name and the answer under the store's name. Hidden and unanswered questions and
 * the asker's identity never appear.
 */
class ListPublicProductQuestions
{
    use AsAction;

    /**
     * @return list<array{public_id: string, question: string, asked_by: string, answer: string|null, answered_by: string, answered_at: string|null}>
     */
    public function handle(Product $product): array
    {
        $product->loadMissing('merchant');

        return array_values($product->questions()->published()->latest('answered_at')->orderByDesc('id')->limit(50)->get()
            ->map(fn (ProductQuestion $question): array => [
                'public_id' => $question->public_id,
                'question' => $question->question,
                'asked_by' => $question->asker_display_name,
                'answer' => $question->answer,
                'answered_by' => $product->merchant->trade_name,
                'answered_at' => $question->answered_at?->toIso8601String(),
            ])
            ->all());
    }
}
