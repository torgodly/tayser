<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Catalog\ProductQuestionStatus;
use App\Events\Catalog\ProductQuestionAnswered;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\ProductQuestion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The store answers a product question (MW-10.2 «تم نشر الإجابة»): the answer is public on the
 * product page under the store's name, and the asker is told (ProductQuestionAnswered). An
 * answer can be corrected; a hidden question cannot be answered.
 */
class AnswerProductQuestion
{
    use AsAction;

    public function handle(User $actor, ProductQuestion $question, string $answer): ProductQuestion
    {
        Gate::forUser($actor)->authorize('answer', $question);
        Validator::make(['answer' => $answer], ['answer' => ['required', 'string', 'min:2', 'max:1000']])->validate();

        return DB::transaction(function () use ($actor, $question, $answer): ProductQuestion {
            $question = ProductQuestion::query()->lockForUpdate()->findOrFail($question->id);

            if ($question->isHidden()) {
                throw new CatalogRefusal(CatalogRefusalReason::QuestionHidden);
            }

            $question->fill(['answer' => trim($answer), 'answered_at' => now(), 'status' => ProductQuestionStatus::Published]);
            $question->answeredBy()->associate($actor)->save();

            ProductQuestionAnswered::dispatch($question);

            return $question;
        });
    }
}
