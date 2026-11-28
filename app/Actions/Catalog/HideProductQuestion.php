<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Catalog\ProductQuestionStatus;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\ProductQuestion;
use App\Models\User;
use App\Support\Catalog\CatalogRules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Hides a product question with a logged reason (MW-10.2 «إخفاء سؤال»: off-topic, duplicate, or
 * about one order and moved to a chat), by the store's product team or Tayser moderation.
 */
class HideProductQuestion
{
    use AsAction;

    public function handle(User $actor, ProductQuestion $question, string $reason): ProductQuestion
    {
        Gate::forUser($actor)->authorize('hide', $question);
        Validator::make(['reason' => $reason], CatalogRules::reason())->validate();

        return DB::transaction(function () use ($actor, $question, $reason): ProductQuestion {
            $question = ProductQuestion::query()->lockForUpdate()->findOrFail($question->id);

            if ($question->isHidden()) {
                throw new CatalogRefusal(CatalogRefusalReason::AlreadyHidden);
            }

            $before = $question->status;
            $question->fill(['status' => ProductQuestionStatus::Hidden, 'hidden_reason' => $reason, 'hidden_at' => now()]);
            $question->hiddenBy()->associate($actor)->save();

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::ProductQuestionHidden,
                actor: $actor,
                organization: $actor->organization,
                subject: $question,
                reason: $reason,
                before: ['status' => $before->value],
                after: ['status' => ProductQuestionStatus::Hidden->value],
            ));

            return $question;
        });
    }
}
