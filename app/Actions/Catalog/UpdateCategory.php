<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Governance\AuditEvent;
use App\Models\Category;
use App\Models\User;
use App\Support\Catalog\CatalogRules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Renames a category or switches it on or off; an inactive category hides its products from
 * customers. Changing how a category may be paid is ChangeCategorySaleMode.
 */
class UpdateCategory
{
    use AsAction;

    public function handle(User $actor, Category $category, string $nameAr, string $nameEn, bool $isActive): Category
    {
        Gate::forUser($actor)->authorize('update', $category);

        Validator::make(['name_ar' => $nameAr, 'name_en' => $nameEn], CatalogRules::categoryNames($category))->validate();

        return DB::transaction(function () use ($actor, $category, $nameAr, $nameEn, $isActive): Category {
            $before = $category->only(['name_ar', 'name_en', 'is_active']);
            $category->fill(['name_ar' => trim($nameAr), 'name_en' => trim($nameEn), 'is_active' => $isActive]);
            $category->lastChangedBy()->associate($actor)->save();

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::CategoryUpdated,
                actor: $actor,
                organization: $actor->organization,
                subject: $category,
                before: $before,
                after: $category->only(['name_ar', 'name_en', 'is_active']),
            ));

            return $category;
        });
    }
}
