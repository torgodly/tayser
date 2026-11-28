<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Catalog\CategoryDetails;
use App\Data\Governance\AuditRecord;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\Category;
use App\Models\User;
use App\Support\Catalog\CatalogRules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Adds a Tayser category with its Arabic and English names and the ways of paying it allows.
 */
class CreateCategory
{
    use AsAction;

    public function handle(User $actor, CategoryDetails $details): Category
    {
        Gate::forUser($actor)->authorize('create', Category::class);

        Validator::make(['name_ar' => $details->nameAr, 'name_en' => $details->nameEn], CatalogRules::categoryNames())->validate();

        if (! $details->installmentsAllowed && ! $details->cashAllowed) {
            throw new CatalogRefusal(CatalogRefusalReason::CategoryNeedsAPaymentWay);
        }

        return DB::transaction(function () use ($actor, $details): Category {
            $category = new Category([
                'name_ar' => trim($details->nameAr),
                'name_en' => trim($details->nameEn),
                'installments_allowed' => $details->installmentsAllowed,
                'cash_allowed' => $details->cashAllowed,
            ]);
            $category->lastChangedBy()->associate($actor)->save();

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::CategoryCreated,
                actor: $actor,
                organization: $actor->organization,
                subject: $category,
                after: $category->only(['name_ar', 'name_en', 'installments_allowed', 'cash_allowed']),
            ));

            return $category;
        });
    }
}
