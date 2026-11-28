<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Enums\Catalog\CatalogRefusalReason;
use App\Enums\Catalog\ProductReportStatus;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Catalog\CatalogRefusal;
use App\Models\ProductReport;
use App\Models\User;
use App\Support\Catalog\CatalogRules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Tayser dismisses a product report (A-6.1 «تجاهل البلاغ») with a logged reason; the product
 * stays on sale.
 */
class DismissProductReport
{
    use AsAction;

    public function handle(User $actor, ProductReport $report, string $reason): ProductReport
    {
        Gate::forUser($actor)->authorize('resolve', $report);
        Validator::make(['reason' => $reason], CatalogRules::reason())->validate();

        return DB::transaction(function () use ($actor, $report, $reason): ProductReport {
            $report = ProductReport::query()->lockForUpdate()->findOrFail($report->id);

            if (! $report->isOpen()) {
                throw new CatalogRefusal(CatalogRefusalReason::ReportResolved);
            }

            $report->fill(['status' => ProductReportStatus::Dismissed, 'resolved_at' => now()]);
            $report->resolvedBy()->associate($actor)->save();

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::ProductReportDismissed,
                actor: $actor,
                organization: $actor->organization,
                subject: $report,
                reason: $reason,
                before: ['status' => ProductReportStatus::Open->value],
                after: ['status' => ProductReportStatus::Dismissed->value],
            ));

            return $report;
        });
    }
}
