<?php

declare(strict_types=1);

use App\Actions\Billing\ExportFinanceFile;
use App\Actions\Billing\OpenSharedFinanceExport;
use App\Actions\Billing\RecordMerchantPayment;
use App\Actions\Billing\ShareFinanceExport;
use App\Data\Billing\FinanceExportRequest;
use App\Enums\Billing\FinanceExportType;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Exceptions\Billing\BillingRefused;
use App\Models\AuditEntry;
use App\Models\FinanceExport;
use App\Models\Merchant;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Facades\Excel;
use Tests\Support\Billing;

beforeEach(function (): void {
    Storage::fake('local');
    $this->billing = Billing::riyada();
    $this->billing->november();
    $this->invoice = $this->billing->issue();
    $this->travelTo(Billing::at('2026-12-03 10:00'));
    RecordMerchantPayment::run($this->billing->finance, $this->billing->payment('6,000.00', $this->invoice));
    $this->request = fn (FinanceExportType $type, ?Merchant $merchant = null): FinanceExportRequest => new FinanceExportRequest(
        $type, $merchant, Billing::at('2026-11-01'), Billing::at('2026-12-31'),
    );
    $this->rows = fn (FinanceExport $export): array => Excel::toArray(new class implements ToArray
    {
        public function array(array $array): void {}
    }, $export->file_path, 'local')[0];
});

it('exports the store\'s invoices to Excel and records the file (MW-7.6)', function (): void {
    $export = ExportFinanceFile::run($this->billing->owner, ($this->request)(FinanceExportType::Invoices, $this->billing->merchant));
    $rows = ($this->rows)($export);

    Storage::disk('local')->assertExists($export->file_path);
    expect($export->file_name)->toBe('tayser-invoices-20261101-20261231.xlsx')
        ->and($export->requestedBy->is($this->billing->owner))->toBeTrue()
        ->and($export->organization_type)->toBe('merchant')
        ->and($rows)->toHaveCount(2)
        ->and($rows[1][0])->toBe('INV-TS-2026-11-0001')
        ->and((float) $rows[1][7])->toBe(9600.0)
        ->and((float) $rows[1][9])->toBe(3600.0)
        ->and(AuditEntry::query()->where('event', 'ledger.exported')->count())->toBe(1);
});

it('exports the payment history', function (): void {
    $rows = ($this->rows)(ExportFinanceFile::run($this->billing->owner, ($this->request)(FinanceExportType::Payments, $this->billing->merchant)));

    expect($rows)->toHaveCount(2)
        ->and($rows[1][4])->toBe('JMH-TR-55812')
        ->and($rows[1][5])->toBe('INV-TS-2026-11-0001');
});

it('exports the share account of the actor\'s own book', function (): void {
    $owner = ($this->rows)(ExportFinanceFile::run($this->billing->owner, ($this->request)(FinanceExportType::Ledger, $this->billing->merchant)));
    $tayser = ExportFinanceFile::run($this->billing->finance, ($this->request)(FinanceExportType::Ledger));

    expect($owner)->toHaveCount(4) // heading, opening balance, the invoice and the payment
        ->and($tayser->organization_type)->toBe('tayser')
        ->and($tayser->merchant_id)->toBeNull()
        ->and(($this->rows)($tayser))->toHaveCount(4);
});

it('lets Tayser export every store\'s invoices', function (): void {
    ExportFinanceFile::run($this->billing->finance, ($this->request)(FinanceExportType::Invoices, Merchant::factory()->create()));
    $all = ExportFinanceFile::run($this->billing->finance, ($this->request)(FinanceExportType::Invoices));

    expect(($this->rows)($all))->toHaveCount(2);
});

it('shares a file by a link valid 7 days', function (): void {
    $export = ExportFinanceFile::run($this->billing->owner, ($this->request)(FinanceExportType::Invoices, $this->billing->merchant));

    $token = ShareFinanceExport::run($this->billing->owner, $export);

    expect($export->refresh()->share_token_hash)->not->toBe($token)
        ->and(OpenSharedFinanceExport::run($token)->is($export))->toBeTrue();

    $this->travel(7)->days();
    expect(fn () => OpenSharedFinanceExport::run($token))->toThrow(BillingRefused::class, 'share_link_unavailable')
        ->and(fn () => OpenSharedFinanceExport::run('guess'))->toThrow(BillingRefused::class, 'share_link_unavailable');
});

it('refuses a period longer than a year or reversed', function (): void {
    new FinanceExportRequest(FinanceExportType::Invoices, null, Billing::at('2025-01-01'), Billing::at('2026-12-31'));
})->throws(BillingRefused::class, 'invalid_period');

it('keeps exports to their organization', function (): void {
    $export = FinanceExport::factory()->for($this->billing->merchant)->create(['requested_by_id' => $this->billing->owner->id]);

    expect(fn () => ExportFinanceFile::run(staffMember(MerchantRole::Owner), ($this->request)(FinanceExportType::Invoices, $this->billing->merchant)))->toThrow(Billing::denied(404))
        ->and(fn () => ExportFinanceFile::run($this->billing->owner, ($this->request)(FinanceExportType::Invoices)))->toThrow(Billing::denied(404))
        ->and(fn () => ExportFinanceFile::run(staffMember(MerchantRole::BranchManager, $this->billing->merchant), ($this->request)(FinanceExportType::Invoices, $this->billing->merchant)))->toThrow(Billing::denied(403))
        ->and(fn () => ExportFinanceFile::run(staffMember(TayserRole::Operations, $this->billing->tayser), ($this->request)(FinanceExportType::Invoices)))->toThrow(Billing::denied(403))
        ->and(fn () => ShareFinanceExport::run($this->billing->finance, $export))->toThrow(Billing::denied(404))
        ->and(fn () => ShareFinanceExport::run(staffMember(MerchantRole::Owner), $export))->toThrow(Billing::denied(404));
});
