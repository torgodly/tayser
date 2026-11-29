<?php

declare(strict_types=1);

use App\Actions\Catalog\CountProductImportRows;
use App\Actions\Catalog\PublishDraftProducts;
use App\Actions\Catalog\StartProductImport;
use App\Enums\Catalog\ProductImportStatus;
use App\Enums\Identity\MerchantRole;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImport;
use App\States\Catalog\ProductStatus\Draft;
use App\States\Catalog\ProductStatus\Published;
use App\Support\Catalog\Import\ProductImportColumns;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Excel as ExcelType;
use Maatwebsite\Excel\Facades\Excel;
use Tests\Support\Catalog;

beforeEach(function (): void {
    Storage::fake('local');
    Notification::fake();
    $this->category = Category::factory()->create(['name_ar' => 'هواتف', 'name_en' => 'Phones']);
    $this->branch = Catalog::branch();
});

/**
 * @param  list<list<int|string|float|null>>  $rows
 */
function importSheet(array $rows): UploadedFile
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

function startImport(Branch $branch, UploadedFile $file, ?string $locale = null): ProductImport
{
    $owner = staffMember(MerchantRole::Owner, $branch->merchant);
    $owner->forceFill(['locale' => $locale])->save();

    return StartProductImport::run($owner, $branch, $file)->fresh() ?? throw new RuntimeException;
}

it('counts the rows at upload and records the rows processed as it goes (MW-2.3 progress)', function (): void {
    $seen = [];
    ProductImport::updated(function (ProductImport $import) use (&$seen): void {
        $seen[] = $import->processed_rows;
    });
    $rows = array_map(fn (int $n): array => ["منتج {$n}", '', 'هواتف', 100 + $n, '', 1], range(1, 12));

    $import = startImport($this->branch, importSheet([ProductImportColumns::ALL, ...$rows]));

    expect($import->status)->toBe(ProductImportStatus::Completed)
        ->and([$import->total_rows, $import->processed_rows])->toBe([12, 12])
        ->and($seen)->toContain(10)
        ->and(end($seen))->toBe(12);
});

it('writes the row errors in the uploader\'s locale, Arabic by default, also on the queue worker', function (): void {
    app()->setLocale('en');
    $bad = [ProductImportColumns::ALL, ['', '', 'هواتف', 100, '', 1], ['سماعات', '', 'هواتف', 100, '', 1]];

    $arabic = startImport($this->branch, importSheet($bad));
    $english = startImport($this->branch, importSheet([ProductImportColumns::ALL, ['', '', 'هواتف', 100, '', 1], ['ساعة', '', 'هواتف', 100, '', 1]]), 'en');

    expect($arabic->locale)->toBe('ar')
        ->and($arabic->row_errors[0]['messages'][0] ?? '')->toMatch('/\p{Arabic}/u')
        ->and($english->row_errors[0]['messages'][0] ?? '')->not->toMatch('/\p{Arabic}/u')
        ->and(app()->getLocale())->toBe('en');
});

it('says how many rows a picked file has, or why it would be refused, before importing («N صفاً»)', function (): void {
    $owner = staffMember(MerchantRole::Owner, $this->branch->merchant);
    $file = importSheet([ProductImportColumns::ALL, ['سامسونج A55', '', 'هواتف', 3750, 3600, 8], ['سماعات', '', 'هواتف', 300, '', 2]]);

    expect(CountProductImportRows::run($owner, $this->branch->merchant, $file))->toBe(['rows' => 2, 'failure_reason' => null, 'failure' => null])
        ->and(CountProductImportRows::run($owner, $this->branch->merchant, importSheet([['اسم', 'سعر'], ['x', 1]]))['failure_reason'])->toBe('columns_changed')
        ->and(fn () => CountProductImportRows::run(staffMember(MerchantRole::Seller, branch: $this->branch), $this->branch->merchant, $file))->toThrow(AuthorizationException::class)
        ->and(ProductImport::query()->count())->toBe(0);

    $this->actingAs($owner)->post(route('merchant.products.imports.count'), ['file' => $file])
        ->assertOk()->assertJson(['rows' => 2]);
});

it('imports the brand and warranty columns (MW-2.2)', function (): void {
    startImport($this->branch, importSheet([
        ProductImportColumns::ALL,
        ['سامسونج A55', '', 'هواتف', 3750, '', 8, '', '', 'Samsung', 12],
        ['ساعة', '', 'هواتف', 300, '', 1, '', '', '', 999],
    ]));

    $phone = Product::query()->where('name', 'سامسونج A55')->sole();
    expect([$phone->brand, $phone->warranty_months])->toBe(['Samsung', 12])
        ->and(Product::query()->where('name', 'ساعة')->exists())->toBeFalse();
});

it('keeps imported products as drafts and publishes, in bulk, the drafts that have an image («نشر»)', function (): void {
    $owner = staffMember(MerchantRole::Owner, $this->branch->merchant);
    startImport($this->branch, importSheet([ProductImportColumns::ALL, ['سامسونج A55', '', 'هواتف', 3750, '', 8], ['سماعات', '', 'هواتف', 300, '', 2]]));
    [$phone, $headphones] = [Product::query()->where('name', 'سامسونج A55')->sole(), Product::query()->where('name', 'سماعات')->sole()];
    $phone->addMedia(UploadedFile::fake()->image('phone.png'))->toMediaCollection(Product::IMAGES);

    expect($phone->status)->toBeInstanceOf(Draft::class)
        ->and(PublishDraftProducts::run($owner, $this->branch->merchant, [$phone->public_id, $headphones->public_id]))->toBe(['published' => 1, 'skipped' => 1])
        ->and($phone->refresh()->status)->toBeInstanceOf(Published::class)
        ->and($headphones->refresh()->status)->toBeInstanceOf(Draft::class)
        ->and(fn () => PublishDraftProducts::run(staffMember(MerchantRole::Seller, branch: $this->branch), $this->branch->merchant, [$headphones->public_id]))->toThrow(AuthorizationException::class);

    $this->actingAs($owner)->post(route('merchant.products.publish-many.store'), ['products' => [$headphones->public_id]])
        ->assertSessionHas('status', 'drafts_published')
        ->assertSessionHas('published', ['published' => 0, 'skipped' => 1]);
});
