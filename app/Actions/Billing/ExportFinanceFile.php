<?php

declare(strict_types=1);

namespace App\Actions\Billing;

use App\Actions\Ledger\ExportAccountStatement;
use App\Actions\Ledger\OpenLedgerBook;
use App\Data\Billing\FinanceExportRequest;
use App\Data\Ledger\LedgerPeriod;
use App\Enums\Billing\FinanceExportType;
use App\Enums\Governance\AuditEvent;
use App\Enums\Ledger\LedgerAccountCode;
use App\Exports\Billing\MerchantPaymentsExport;
use App\Exports\Billing\ShareInvoicesExport;
use App\Models\FinanceExport;
use App\Models\LedgerAccount;
use App\Models\Merchant;
use App\Models\TayserOrganization;
use App\Models\User;
use App\Support\Billing\BillingAudit;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use LogicException;
use Lorisleiva\Actions\Concerns\AsAction;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Exports share invoices, payments or the share ledger account to Excel (MW-7.6, A-7.3), stores the
 * file on the private disk and records the export (MW-7.6 «تم حفظ الملف»: file name and place), so
 * it can be downloaded or shared later. The ledger file is the actor's own book: the store's payable
 * to Tayser, or Tayser's receivable from stores. PDF is not offered (no PDF package). Audited.
 */
class ExportFinanceFile
{
    use AsAction;

    public function handle(User $actor, FinanceExportRequest $request): FinanceExport
    {
        Gate::forUser($actor)->authorize('create', [FinanceExport::class, $request->merchant]);

        $export = new FinanceExport([
            'type' => $request->type,
            'period_from' => $request->from->toDateString(),
            'period_until' => $request->until->toDateString(),
            'file_name' => $request->fileName(),
            'file_path' => 'finance-exports/'.str()->ulid()->toBase32().'.xlsx',
        ]);

        Excel::store($this->sheet($actor, $request), $export->file_path, 'local');

        $export->organization()->associate($actor->organization);
        $export->merchant()->associate($request->merchant);
        $export->requestedBy()->associate($actor)->save();

        // The ledger file was already audited by ExportAccountStatement.
        if ($request->type !== FinanceExportType::Ledger) {
            $this->audit($actor, $request, $export);
        }

        return $export;
    }

    private function audit(User $actor, FinanceExportRequest $request, FinanceExport $export): void
    {
        BillingAudit::record(AuditEvent::LedgerExported, $actor, $export, after: [
            'report' => 'finance_'.$request->type->value, 'merchant' => $request->merchant?->public_id,
            'from' => $request->from->toDateString(), 'until' => $request->until->toDateString(),
        ]);
    }

    private function sheet(User $actor, FinanceExportRequest $request): Export
    {
        return match ($request->type) {
            FinanceExportType::Invoices => new ShareInvoicesExport($request),
            FinanceExportType::Payments => new MerchantPaymentsExport($request),
            FinanceExportType::Ledger => ExportAccountStatement::run($actor, $this->shareAccount($actor), $this->period($request)),
        };
    }

    /**
     * The request's Tripoli days as posting instants: from its first day's start to the day after its last.
     */
    private function period(FinanceExportRequest $request): LedgerPeriod
    {
        $zone = LedgerPeriod::businessTimezone();

        return new LedgerPeriod(
            CarbonImmutable::parse($request->from->toDateString(), $zone)->utc(),
            CarbonImmutable::parse($request->until->toDateString(), $zone)->addDay()->utc(),
        );
    }

    private function shareAccount(User $actor): LedgerAccount
    {
        $book = $actor->organization instanceof Merchant ? $actor->organization : TayserOrganization::current();
        $code = $book instanceof Merchant ? LedgerAccountCode::TayserSharePayable : LedgerAccountCode::ReceivableFromMerchants;
        $account = collect(OpenLedgerBook::run($book))->first(fn (LedgerAccount $account): bool => $account->code === $code);

        return $account ?? throw new LogicException("The {$code->value} account is missing.");
    }
}
