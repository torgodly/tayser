<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Catalog\CatalogNotice;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\User;
use App\Support\Catalog\CatalogRules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Sets how products of a category may be paid (A-6.2 «جعل فئة كاش فقط»): cash only, installments
 * only, or both. A single confirmation by the content team, no second approval (admin-web.md
 * §1.2). It applies at once together with the cash switch: a cash-only category vanishes from
 * the app while cash is off. Every merchant selling in the category is notified.
 */
class ChangeCategorySaleMode
{
    use AsAction;

    public function handle(User $actor, Category $category, bool $installmentsAllowed, bool $cashAllowed, string $reason): Category
    {
        Gate::forUser($actor)->authorize('update', $category);
        Validator::make(['reason' => $reason], CatalogRules::reason())->validate();

        if (! $installmentsAllowed && ! $cashAllowed) {
            throw new CatalogRefusal(CatalogRefusalReason::CategoryNeedsAPaymentWay);
        }

        return DB::transaction(function () use ($actor, $category, $installmentsAllowed, $cashAllowed, $reason): Category {
            $category = Category::query()->lockForUpdate()->findOrFail($category->id);
            $before = $category->only(['installments_allowed', 'cash_allowed']);
            $category->fill(['installments_allowed' => $installmentsAllowed, 'cash_allowed' => $cashAllowed]);

            if (! $category->isDirty()) {
                return $category;
            }

            $category->lastChangedBy()->associate($actor)->save();

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::CategorySaleModeChanged,
                actor: $actor,
                organization: $actor->organization,
                subject: $category,
                reason: $reason,
                before: $before,
                after: $category->only(['installments_allowed', 'cash_allowed']),
            ));

            $this->notifyMerchants($category, $reason);

            return $category;
        });
    }

    private function notifyMerchants(Category $category, string $reason): void
    {
        $subject = [
            'category' => $category->public_id,
            'name_ar' => $category->name_ar,
            'name_en' => $category->name_en,
            'installments_allowed' => (int) $category->installments_allowed,
            'cash_allowed' => (int) $category->cash_allowed,
            'reason' => $reason,
        ];

        Merchant::query()
            ->whereHas('products', fn ($products) => $products->whereBelongsTo($category))
            ->each(fn (Merchant $merchant) => NotifyMerchantProductTeam::run($merchant, CatalogNotice::CategorySaleModeChanged, $subject));
    }
}
