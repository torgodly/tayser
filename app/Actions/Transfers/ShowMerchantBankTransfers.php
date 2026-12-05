<?php

declare(strict_types=1);

namespace App\Actions\Transfers;

use App\Enums\Identity\Permissions\MerchantPermission as Can;
use App\Http\Portals\PortalContext;
use App\Models\Merchant;
use App\Models\MerchantTransfer;
use App\Models\User;
use App\States\Transfers\MerchantTransferStatus\Late;
use App\Support\Deductions\DeductionCalendar;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The «تحويلات المصرف» page (MW-6.3), under «الأقساط»: the account the bank pays into (its bank and last four digits,
 * never the full number), the KPI cards, the oldest late transfer, a page of the monthly transfers with the next one at the top, deferred behind
 * the page's skeleton. `?transfer=` opens a transfer's panel: its figures, reference and installments.
 */
class ShowMerchantBankTransfers
{
    use AsAction;

    public const int PER_PAGE = 10;

    /**
     * @return array<string, mixed>
     */
    public function handle(User $actor, Merchant $merchant): array
    {
        $transfers = ListMerchantTransfers::run($actor, $merchant, self::PER_PAGE);
        $rows = $transfers->items;
        $account = $merchant->transferAccounts()->usable()->with('bank')->first();

        return [
            'account' => $account === null ? null : ['bank' => $account->bank->name, 'last4' => $account->iban_last4],
            'summary' => $transfers->summary,
            'late' => $this->late($merchant),
            'transfers' => [
                'data' => array_values($rows->items()),
                'meta' => ['current_page' => $rows->currentPage(), 'last_page' => $rows->lastPage(), 'per_page' => $rows->perPage(), 'total' => $rows->total()],
            ],
        ];
    }

    /**
     * The oldest transfer past its day (the page's «تحويل ديسمبر متأخر يومين» notice): its scheduled day and how many
     * days late it is in Tripoli.
     *
     * @return array{scheduled_on: string, days: int, bank: string}|null
     */
    private function late(Merchant $merchant): ?array
    {
        $late = $merchant->merchantTransfers()->whereState('status', Late::class)->with('bank')->orderBy('scheduled_on')->first();

        if ($late === null) {
            return null;
        }

        $today = DeductionCalendar::today();
        $due = CarbonImmutable::parse($late->scheduled_on->toDateString(), $today->timezone);

        return [
            'scheduled_on' => $late->scheduled_on->toDateString(),
            'days' => max(1, (int) round($due->diffInDays($today, true))),
            'bank' => $late->bank->name,
        ];
    }

    public function authorize(ActionRequest $request): bool
    {
        $user = $request->user();

        return $user instanceof User && $user->hasPermissionTo(Can::FinanceView);
    }

    public function asController(ActionRequest $request): Response
    {
        [$actor, $merchant] = PortalContext::merchantStaff($request);

        return Inertia::render('merchant/bank-transfers', [
            'page' => Inertia::defer(fn (): array => $this->handle($actor, $merchant)),
            'transfer' => fn (): ?array => $this->transfer($request, $actor, $merchant),
        ]);
    }

    /**
     * The panel of `?transfer=`: another store's transfer is a 404.
     *
     * @return array<string, mixed>|null
     */
    private function transfer(ActionRequest $request, User $actor, Merchant $merchant): ?array
    {
        $publicId = $request->query('transfer');

        if (! is_string($publicId)) {
            return null;
        }

        $transfer = MerchantTransfer::query()->whereBelongsTo($merchant)->where('public_id', $publicId)->firstOrFail();
        $details = ShowMerchantTransfer::run($actor, $transfer, 100);

        return [
            ...$details->summary['transfer'],
            'second_attempt_count' => $details->summary['second_attempt_count'],
            'installments' => array_values($details->items->items()),
            'installments_total' => $details->items->total(),
        ];
    }
}
