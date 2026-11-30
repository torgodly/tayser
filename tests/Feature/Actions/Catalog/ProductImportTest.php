<?php

declare(strict_types=1);

use App\Actions\Catalog\DownloadProductImportTemplate;
use App\Actions\Catalog\ProcessProductImport;
use App\Actions\Catalog\StartProductImport;
use App\Enums\Catalog\CatalogNotice;
use App\Enums\Catalog\ProductImportFailure;
use App\Enums\Catalog\ProductImportStatus;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\MerchantRole;
use App\Models\AuditEntry;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImport;
use App\Notifications\Catalog\CatalogNotification;
use App\States\Catalog\ProductStatus\Draft;
use App\States\Catalog\ProductStatus\Published;
use App\Support\Catalog\Import\ProductImportColumns;
use App\Support\Catalog\Import\ProductImportTemplate;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Excel as ExcelType;
use Maatwebsite\Excel\Facades\Excel;
use Tests\Support\Catalog;

beforeEach(function (): void {
    Storage::fake('local');
    Category::factory()->create(['name_ar' => 'هواتف', 'name_en' => 'Phones']);
});

/**
 * An uploaded .xlsx holding the given rows (the first row is the heading row).
 *
 * @param  list<list<int|string|float|null>>  $rows
 */
function spreadsheet(array $rows): UploadedFile
{
    $export = new class($rows) implements FromArray
    {
        /** @param  list<list<int|string|float|null>>  $rows */
        public function __construct(private readonly array $rows) {}

        /** @return list<list<int|string|float|null>> */
        public function array(): array
        {
            return $this->rows;
        }
    };

    return UploadedFile::fake()->createWithContent('products.xlsx', (string) Excel::raw($export, ExcelType::XLSX));
}

function importInto(Branch $branch, UploadedFile $file, bool $confirmLargePriceChanges = false): ProductImport
{
    return StartProductImport::run(staffMember(MerchantRole::Owner, $branch->merchant), $branch, $file, $confirmLargePriceChanges)->fresh() ?? throw new RuntimeException;
}

it('creates new products as drafts, updates existing ones by name and sets the branch quantity', function (): void {
    Notification::fake();
    $branch = Catalog::branch();
    $existing = Catalog::product($branch, 2, ['name' => 'سماعات JBL Tune', 'merchant_installment_amount' => 300_000, 'merchant_cash_amount' => 290_000]);

    $import = importInto($branch, spreadsheet([
        ProductImportColumns::ALL,
        ['سامسونج A55', 'SM-A556', 'هواتف', 3750, '3600.00', 8, '6,12', 'هاتف 256GB'],
        ['سماعات JBL Tune', '', 'Phones', 320, 300, 15, '', ''],
    ]));

    $new = Product::query()->where('name', 'سامسونج A55')->sole();
    expect($import->status)->toBe(ProductImportStatus::Completed)
        ->and([$import->total_rows, $import->created_count, $import->updated_count, $import->error_rows])->toBe([2, 1, 1, 0])
        ->and($new->status)->toBeInstanceOf(Draft::class)
        ->and($new->merchant_installment_amount)->toBe(3_750_000)
        ->and($new->allowed_plan_months->map->value->all())->toBe([6, 12])
        ->and(Catalog::stock($new, $branch)->quantity)->toBe(8)
        ->and($existing->fresh()?->merchant_installment_amount)->toBe(320_000)
        ->and($existing->fresh()?->status)->toBeInstanceOf(Published::class)
        ->and(Catalog::stock($existing, $branch)->quantity)->toBe(15)
        ->and($import->getFirstMedia(ProductImport::ERRORS))->toBeNull();
    Notification::assertSentTo($import->uploadedBy, CatalogNotification::class, fn (CatalogNotification $n): bool => $n->notice === CatalogNotice::ImportFinished);
});

it('applies the good rows, reports every bad row with its fix and an errors file', function (): void {
    $branch = Catalog::branch();

    $import = importInto($branch, spreadsheet([
        ProductImportColumns::ALL,
        ['سامسونج A55', '', 'هواتف', 3750, 3600, 8, '', ''],
        ['', '', 'هواتف', 100, '', 1, '', ''],
        ['ثلاجة', '', 'أجهزة غير موجودة', 100, '', 1, '', ''],
        ['ساعة', '', 'هواتف', -5, '', 'كثير', '5', ''],
        [null, null, null, null, null, null, null, null],
    ]));

    expect($import->status)->toBe(ProductImportStatus::Partial)
        ->and([$import->total_rows, $import->valid_rows, $import->error_rows, $import->created_count])->toBe([4, 1, 3, 1])
        ->and(array_column($import->row_errors ?? [], 'row'))->toBe([3, 4, 5])
        ->and($import->getFirstMedia(ProductImport::ERRORS))->not->toBeNull()
        ->and(Product::query()->count())->toBe(1);
});

it('changes nothing when every row is bad', function (): void {
    $branch = Catalog::branch();

    $import = importInto($branch, spreadsheet([ProductImportColumns::ALL, ['', '', '', '', '', '', '', '']]))->refresh();
    $bad = importInto($branch, spreadsheet([ProductImportColumns::ALL, ['ساعة', '', 'هواتف', 0, '', 1, '', '']]));

    expect($import->status)->toBe(ProductImportStatus::Failed)->and($import->failure_reason)->toBe(ProductImportFailure::NoRows)
        ->and($bad->status)->toBe(ProductImportStatus::Failed)->and($bad->failure_reason)->toBe(ProductImportFailure::AllRowsInvalid)
        ->and(Product::query()->count())->toBe(0);
});

it('imports nothing from a file whose columns changed or that is not a spreadsheet', function (): void {
    $branch = Catalog::branch();

    $columns = importInto($branch, spreadsheet([['الاسم', 'السعر'], ['سامسونج', 3750]]));
    $owner = staffMember(MerchantRole::Owner, $branch->merchant);
    $garbage = StartProductImport::run($owner, $branch, UploadedFile::fake()->createWithContent('products.xlsx', 'not a zip at all'))->fresh();

    expect($columns->failure_reason)->toBe(ProductImportFailure::ColumnsChanged)
        ->and($garbage?->failure_reason)->toBe(ProductImportFailure::InvalidFile)
        ->and(Product::query()->count())->toBe(0);
});

it('refuses other file types and runs each import once', function (): void {
    $branch = Catalog::branch();
    $owner = staffMember(MerchantRole::Owner, $branch->merchant);

    expect(fn () => StartProductImport::run($owner, $branch, UploadedFile::fake()->create('products.pdf', 10)))->toThrow(ValidationException::class);

    $import = importInto($branch, spreadsheet([ProductImportColumns::ALL, ['سامسونج A55', '', 'هواتف', 3750, 3600, 8, '', '']]));
    ProcessProductImport::run($import);

    expect(Product::query()->count())->toBe(1)->and($import->fresh()?->created_count)->toBe(1);
});

it('lets branch managers import into their branch only, never sellers or other stores', function (): void {
    $branch = Catalog::branch();
    $other = Catalog::branch($branch->merchant);
    $manager = staffMember(MerchantRole::BranchManager, branch: $branch);
    $file = spreadsheet([ProductImportColumns::ALL]);

    expect(StartProductImport::run($manager, $branch, $file)->exists)->toBeTrue()
        ->and(fn () => StartProductImport::run($manager, $other, $file))->toThrow(AuthorizationException::class)
        ->and(fn () => StartProductImport::run(staffMember(MerchantRole::Seller, branch: $branch), $branch, $file))->toThrow(AuthorizationException::class)
        ->and(fn () => StartProductImport::run(staffMember(MerchantRole::Owner), $branch, $file))->toThrow(AuthorizationException::class);
});

it('offers the template with the Arabic columns and an example row', function (): void {
    $owner = staffMember(MerchantRole::Owner);
    $template = DownloadProductImportTemplate::run($owner, $owner->organization);

    expect($template)->toBeInstanceOf(ProductImportTemplate::class)
        ->and($template->headings())->toBe(['الاسم', 'SKU', 'الفئة', 'سعر التقسيط', 'سعر الكاش', 'الكمية', 'مدد التقسيط', 'الوصف', 'الماركة', 'الضمان (أشهر)'])
        ->and(array_map(ProductImportColumns::keyFor(...), $template->headings()))->toBe(ProductImportColumns::ALL)
        ->and($template->array())->toHaveCount(1)
        ->and(fn () => DownloadProductImportTemplate::run(staffMember(MerchantRole::Seller, $owner->organization), $owner->organization))->toThrow(AuthorizationException::class);
});

it('refuses a row whose price moves more than 30% unless the import confirmed large changes, and audits price changes (QA M7)', function (): void {
    $branch = Catalog::branch();
    $product = Catalog::product($branch, 2, ['name' => 'سماعات JBL Tune', 'merchant_installment_amount' => 300_000, 'merchant_cash_amount' => null]);
    $row = [ProductImportColumns::ALL, ['سماعات JBL Tune', '', 'Phones', 500, '', 4, '', '']];

    $refused = importInto($branch, spreadsheet([...$row, ['سامسونج A55', '', 'هواتف', 3750, 3600, 8, '', '']]));

    expect($refused->status)->toBe(ProductImportStatus::Partial)
        ->and($refused->row_errors[0]['row'] ?? null)->toBe(2)
        ->and($refused->row_errors[0]['messages'][0] ?? '')->toContain('30%')
        ->and($product->fresh()?->merchant_installment_amount)->toBe(300_000)
        ->and(Catalog::stock($product, $branch)->quantity)->toBe(2);

    $confirmed = importInto($branch, spreadsheet($row), confirmLargePriceChanges: true);
    $audit = AuditEntry::query()->where('event', AuditEvent::ProductPricesChanged->value)->sole();

    expect($confirmed->status)->toBe(ProductImportStatus::Completed)
        ->and($product->fresh()?->merchant_installment_amount)->toBe(500_000)
        ->and($audit->subject_id)->toBe($product->id)
        ->and($audit->causer_id)->toBe($confirmed->uploaded_by_id)
        ->and($audit->properties['before']['merchant_installment_amount'])->toBe(300_000)
        ->and($audit->properties['after']['merchant_installment_amount'])->toBe(500_000);
});
