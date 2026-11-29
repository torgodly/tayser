<?php

declare(strict_types=1);

use App\Actions\Ledger\BuildAccountStatement;
use App\Actions\Ledger\BuildTrialBalance;
use App\Actions\Ledger\ExportAccountStatement;
use App\Actions\Ledger\ExportTrialBalance;
use App\Actions\Ledger\OpenLedgerBook;
use App\Actions\Ledger\PostLedgerEvent;
use App\Contracts\StaffRole;
use App\Data\Ledger\Events\MerchantTransferEvent;
use App\Data\Ledger\LedgerPeriod;
use App\Data\Ledger\StatementQuery;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Enums\Ledger\LedgerAccountCode as A;
use App\Models\AuditEntry;
use App\Models\Bank;
use App\Models\Merchant;
use App\Models\TayserOrganization;
use App\Support\Ledger\LedgerPostings;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Tests\Support\FakeLedgerSource;

beforeEach(function (): void {
    $this->tayser = TayserOrganization::factory()->create();
    $this->merchant = Merchant::factory()->create();
    $this->bank = Bank::factory()->create();
    $this->books = ['merchant' => $this->merchant, 'bank' => $this->bank, 'tayser' => $this->tayser];
    PostLedgerEvent::run(LedgerPostings::transferToMerchant(new MerchantTransferEvent(
        $this->bank, $this->merchant, FakeLedgerSource::record(), Lyd::of('46,800.00'), CarbonImmutable::parse('2026-12-01 09:00', 'Africa/Tripoli'),
    )));
});

/**
 * Reads back the first sheet of an export.
 */
function exportedSheet(object $export): Worksheet
{
    $path = sys_get_temp_dir().'/ledger-export-'.uniqid().'.xlsx';
    file_put_contents($path, Excel::raw($export, ExcelWriter::XLSX));

    try {
        return IOFactory::load($path)->getSheet(0);
    } finally {
        unlink($path);
    }
}

it('lets each organization read only its own book', function (StaffRole $role, string $ownBook, bool $allowed): void {
    $actor = staffMember($role, $this->books[$ownBook]);

    foreach ($this->books as $name => $book) {
        $attempt = fn () => BuildTrialBalance::run($actor, $book);

        if ($name !== $ownBook) {
            expect($attempt)->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404));
        } elseif ($allowed) {
            expect($attempt()->isBalanced())->toBeTrue();
        } else {
            expect($attempt)->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBeNull());
        }
    }
})->with([
    'merchant owner' => [MerchantRole::Owner, 'merchant', true],
    'merchant branch manager' => [MerchantRole::BranchManager, 'merchant', false],
    'merchant seller' => [MerchantRole::Seller, 'merchant', false],
    'bank collection officer (accountant)' => [BankRole::CollectionOfficer, 'bank', true],
    'bank manager' => [BankRole::Manager, 'bank', true],
    'bank activation officer' => [BankRole::ActivationOfficer, 'bank', false],
    'bank system administrator' => [BankRole::SystemAdmin, 'bank', false],
    'Tayser finance' => [TayserRole::Finance, 'tayser', true],
    'Tayser general manager' => [TayserRole::GeneralManager, 'tayser', true],
    'Tayser operations' => [TayserRole::Operations, 'tayser', false],
]);

it('hides another organization\'s account statement (404)', function (): void {
    $bankAccount = collect(OpenLedgerBook::run($this->bank))->first();

    BuildAccountStatement::run(staffMember(MerchantRole::Owner, $this->merchant), new StatementQuery($bankAccount));
})->throws(AuthorizationException::class);

it('refuses a suspended staff member', function (): void {
    $owner = staffMember(MerchantRole::Owner, $this->merchant);
    $owner->forceFill(['status' => 'suspended'])->save();

    BuildTrialBalance::run($owner, $this->merchant);
})->throws(AuthorizationException::class);

it('exports an account statement as a right-to-left Arabic sheet and logs the export', function (): void {
    $officer = staffMember(BankRole::CollectionOfficer, $this->bank);
    $clearing = $this->bank->ledgerAccounts()->where('code', A::PayableToMerchants)->sole();

    $sheet = exportedSheet(ExportAccountStatement::run($officer, $clearing, LedgerPeriod::month(CarbonImmutable::parse('2026-12-05'))));

    expect($sheet->getRightToLeft())->toBeTrue()
        ->and($sheet->getTitle())->toBe('2203')
        ->and($sheet->rangeToArray('A1:G1')[0])->toBe(['التاريخ', 'رقم القيد', 'النوع', 'البيان', 'مدين', 'دائن', 'الرصيد'])
        ->and($sheet->getCell('C2')->getValue())->toBe('رصيد أول المدة')
        ->and($sheet->getCell('A3')->getValue())->toBe('2026-12-01')
        ->and($sheet->getCell('C3')->getValue())->toBe('تحويل للمحل')
        ->and((string) $sheet->getCell('F3')->getValue())->toBe('46800')
        ->and((string) $sheet->getCell('G3')->getValue())->toBe('46800')
        ->and(AuditEntry::query()->where('event', AuditEvent::LedgerExported->value)->sole()->causer_id)->toBe($officer->id);
});

it('exports the trial balance with Arabic headers and a balanced totals row', function (): void {
    $sheet = exportedSheet(ExportTrialBalance::run(staffMember(MerchantRole::Owner, $this->merchant), $this->merchant, CarbonImmutable::parse('2026-12-31')));

    expect($sheet->getRightToLeft())->toBeTrue()
        ->and($sheet->getCell('A1')->getValue())->toBe('رقم الحساب')
        ->and($sheet->getCell('B3')->getValue())->toBe('الحساب المصرفي للمحل')
        ->and((string) $sheet->getCell('F3')->getValue())->toBe('46800')
        ->and($sheet->getCell('B17')->getValue())->toBe('الإجمالي') // 15 merchant accounts with 1115 receivable from drivers
        ->and((string) $sheet->getCell('F17')->getValue())->toBe((string) $sheet->getCell('G17')->getValue());
});

it('refuses exports without the export permission', function (): void {
    $operations = staffMember(TayserRole::Operations, $this->tayser);

    ExportTrialBalance::run($operations, $this->tayser);
})->throws(AuthorizationException::class);
