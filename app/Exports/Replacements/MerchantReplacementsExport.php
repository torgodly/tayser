<?php

declare(strict_types=1);

namespace App\Exports\Replacements;

use App\Data\Replacements\ReplacementListFilter;
use App\Exports\Ledger\RightToLeftSheet;
use App\Models\ReplacementRequest;
use App\Models\User;
use App\Support\Money\Lyd;
use App\Support\Orders\OrderPresenter;
use App\Support\Replacements\ReplacementQuery;
use Generator;
use Maatwebsite\Excel\Concerns\FromGenerator;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * The store's replacement requests as an Excel sheet («تصدير», MW-5.0), with the list's filters: the request and order
 * references, date (Tripoli), branch, the customer's abbreviated name and masked phone, the product, the defect, the
 * order value, the status and a rejection's reason. Read in chunks of 500.
 */
final class MerchantReplacementsExport implements FromGenerator, ShouldAutoSize, WithEvents, WithHeadings, WithTitle
{
    use RightToLeftSheet;

    public function __construct(private readonly User $actor, private readonly ReplacementListFilter $filter) {}

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return array_map(fn (string $key): string => __("replacements.export.{$key}", locale: 'ar'), [
            'reference', 'order', 'created_at', 'branch', 'customer', 'phone', 'product', 'defect', 'total', 'status', 'reason',
        ]);
    }

    public function title(): string
    {
        return __('replacements.export.title', locale: 'ar');
    }

    public function generator(): Generator
    {
        $requests = ReplacementQuery::filtered(ReplacementRequest::query()->visibleTo($this->actor)->with(['customer', 'branch', 'order', 'item']), $this->filter)->lazy(500);

        /** @var ReplacementRequest $request */
        foreach ($requests as $request) {
            yield [
                (string) $request->reference,
                (string) $request->order->reference,
                $request->created_at->setTimezone(ReplacementListFilter::TIMEZONE)->format('Y-m-d H:i'),
                $request->branch->name,
                $request->customer->shopperDisplayName(),
                OrderPresenter::maskedPhone($request->customer),
                $request->item->name,
                $request->defect_summary,
                Lyd::ofDirham($request->order->total_amount)->toDecimalString(),
                $request->status->label('ar'),
                $request->rejection_reason?->label('ar') ?? '',
            ];
        }
    }
}
