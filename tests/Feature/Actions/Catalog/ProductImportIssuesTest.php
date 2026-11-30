<?php

declare(strict_types=1);

use App\Actions\Catalog\StartProductImport;
use App\Enums\Catalog\ProductImportStatus;
use App\Enums\Identity\MerchantRole;
use App\Models\Category;
use App\Models\ProductImport;
use App\Support\Catalog\Import\ProductImportColumns;
use App\Support\Catalog\Import\ProductImportSheet;
use App\Support\Catalog\ProductImportPresenter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Excel as ExcelType;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Support\Catalog;

beforeEach(function (): void {
    Storage::fake('local');
    Notification::fake();
    Category::factory()->create(['name_ar' => 'هواتف', 'name_en' => 'Phones']);
    $this->branch = Catalog::branch();
    $this->owner = staffMember(MerchantRole::Owner, $this->branch->merchant);
});

/**
 * @param  list<list<int|string|null>>  $rows
 */
function arabicImportFile(array $rows): UploadedFile
{
    $export = new class($rows) implements FromArray
    {
        /** @param  list<list<int|string|null>>  $rows */
        public function __construct(private readonly array $rows) {}

        /** @return list<list<int|string|null>> */
        public function array(): array
        {
            return $this->rows;
        }
    };

    return UploadedFile::fake()->createWithContent('منتجات.xlsx', (string) Excel::raw($export, ExcelType::XLSX));
}

it('reads the template\'s Arabic headings and says, per bad row, the problem, its fix and its severity', function (): void {
    $file = arabicImportFile([
        ProductImportColumns::headings(),
        ['سامسونج A55', 'SM-A556', 'هواتف', 3750, '', 8, '', '', 'سامسونج', 12],
        ['', 'X-1', 'هواتف', '', '', 'خمسة', '', '', '', ''],
        ['ساعة', '', 'ألعاب', 100, '', 1, '', '', '', ''],
    ]);

    $import = StartProductImport::run($this->owner, $this->branch, $file)->fresh() ?? throw new RuntimeException;
    $details = ProductImportPresenter::details($import);

    expect($import->status)->toBe(ProductImportStatus::Partial)
        ->and($import->created_count)->toBe(1)
        ->and($details['row_errors'][0]['row'])->toBe(3)
        ->and($details['row_errors'][0]['sku'])->toBe('X-1')
        ->and(array_column($details['row_errors'][0]['issues'], 'problem'))->toBe(['الاسم فارغ', 'السعر فارغ', 'الكمية ليست رقماً'])
        ->and($details['row_errors'][0]['issues'][1])->toBe(['problem' => 'السعر فارغ', 'fix' => 'اكتب السعر بالدينار', 'severity' => 'error'])
        ->and($details['row_errors'][1]['issues'][0]['problem'])->toBe('الفئة «ألعاب» غير معروفة');
});

it('marks a large price change as a warning to confirm', function (): void {
    Catalog::product($this->branch, 2, ['name' => 'سماعات JBL', 'merchant_installment_amount' => 300_000, 'merchant_cash_amount' => null]);

    $import = StartProductImport::run($this->owner, $this->branch, arabicImportFile([
        ProductImportColumns::ALL,
        ['سماعات JBL', '', 'Phones', 500, '', 4],
        ['سامسونج A55', '', 'هواتف', 3750, '', 8],
    ]))->fresh() ?? throw new RuntimeException;

    expect($import->row_errors[0]['issues'][0]['severity'] ?? null)->toBe('warning')
        ->and($import->row_errors[0]['issues'][0]['fix'] ?? '')->toContain('تأكد من السعر');
});

it('writes the errors file with Arabic headings, the problem and the fix', function (): void {
    $import = StartProductImport::run($this->owner, $this->branch, arabicImportFile([
        ProductImportColumns::headings(),
        ['سامسونج A55', '', 'هواتف', 3750, '', 8],
        ['', '', 'هواتف', 100, '', 1],
    ]))->fresh() ?? throw new RuntimeException;

    $rows = Excel::toArray(new ProductImportSheet, $import->getFirstMedia(ProductImport::ERRORS)?->getPath() ?? '')[0];

    expect($rows[0][0])->toBe('الصف')
        ->and($rows[0][1])->toBe('الاسم')
        ->and(array_slice($rows[0], -2))->toBe(['المشكلة', 'الحل'])
        ->and(array_slice($rows[1], -2))->toBe(['الاسم فارغ', 'اكتب اسم المنتج']);
});

it('reports a negative price as negative, not as «السعر 0» or a bad format', function (): void {
    $import = StartProductImport::run($this->owner, $this->branch, arabicImportFile([
        ProductImportColumns::headings(),
        ['سامسونج A55', '', 'هواتف', 3750, '', 8],
        ['ساعة', '', 'هواتف', -5, '-2.5', 1],
    ]))->fresh() ?? throw new RuntimeException;

    expect($import->row_errors[0]['issues'] ?? [])->toBe([
        ['problem' => 'السعر بالسالب', 'fix' => 'اكتب السعر بالدينار، أكبر من 0', 'severity' => 'error'],
        ['problem' => 'سعر الكاش بالسالب', 'fix' => 'اكتب السعر بالدينار أكبر من 0، أو اتركه فارغاً', 'severity' => 'error'],
    ]);
});

it('names the errors file\'s sheet in Arabic, right to left', function (): void {
    $import = StartProductImport::run($this->owner, $this->branch, arabicImportFile([
        ProductImportColumns::headings(),
        ['سامسونج A55', '', 'هواتف', 3750, '', 8],
        ['', '', 'هواتف', 100, '', 1],
    ]))->fresh() ?? throw new RuntimeException;

    $sheet = IOFactory::load($import->getFirstMedia(ProductImport::ERRORS)?->getPath() ?? '')->getActiveSheet();

    expect($sheet->getTitle())->toBe('الأخطاء')->and($sheet->getRightToLeft())->toBeTrue();
});
