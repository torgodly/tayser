<?php

declare(strict_types=1);

namespace Database\Seeders\Concerns;

use App\Actions\Catalog\ProcessProductImport;
use App\Actions\Catalog\StartProductImport;
use App\Models\Merchant;
use App\Models\ProductImport;
use App\Models\User;
use App\Support\Catalog\Import\ProductImportColumns;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * One finished Excel import for the demo store (MW-2.3 «استيراد منتجات» 4103:41515): new products as drafts and rows
 * with errors (an empty price, a quantity that is not a number, an unknown category), so the import page, its errors
 * table and the errors file can be opened from the «انتهى الاستيراد» notification.
 */
trait SeedsDemoProductImport
{
    protected function seedDemoImport(Merchant $merchant): void
    {
        $owner = User::query()->where('organization_type', 'merchant')->where('organization_id', $merchant->id)->whereNull('branch_id')->first();
        $branch = $merchant->branches()->orderBy('id')->first();

        if ($owner === null || $branch === null || ProductImport::query()->whereBelongsTo($merchant)->exists()) {
            return;
        }

        $rows = [
            ProductImportColumns::headings(),
            ['سماعات أنكر Q20', 'ANK-Q20', 'سماعات وإكسسوارات', '450', '420', '12', '', 'سماعات لاسلكية', 'أنكر', '12'],
            ['شاحن سامسونج 25 واط', 'SM-25W', 'سماعات وإكسسوارات', '120', '110', '30', '', '', 'سامسونج', '6'],
            ['آيفون 15 برو', '', 'هواتف', '', '', '4', '', '', 'أبل', '12'],
            ['شاحن Anker', 'ANK-20', 'سماعات وإكسسوارات', '90', '', 'خمسة', '', '', '', ''],
            ['غسالة Beko 8', 'BK-8', 'غسالات', '2100', '', '3', '', '', 'Beko', '24'],
        ];
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray($rows);
        ob_start();
        (new Xlsx($spreadsheet))->save('php://output');
        $file = UploadedFile::fake()->createWithContent('منتجات-الريادة.xlsx', (string) ob_get_clean());

        ProcessProductImport::run(StartProductImport::run($owner, $branch, $file));
    }
}
