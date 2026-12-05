<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Enums\Fulfilment\CashCollectionStatus;
use App\Enums\Fulfilment\FulfilmentNotice;
use App\Enums\Fulfilment\FulfilmentRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\Permissions\MerchantPermission;
use App\Enums\Orders\OrderEventType;
use App\Exceptions\Fulfilment\FulfilmentRefusal;
use App\Http\Portals\PortalContext;
use App\Models\CashCollection;
use App\Models\User;
use App\Support\Fulfilment\CashLedger;
use App\Support\Fulfilment\DeliveryOutcome;
use App\Support\Fulfilment\FulfilmentAudit;
use App\Support\Fulfilment\FulfilmentPresenter;
use App\Support\Money\AmountInput;
use App\Support\Money\Lyd;
use App\Support\Orders\OrderLifecycle;
use App\Support\Orders\OrderTimeline;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The branch counts the cash the driver brings (MW-4.3 «استلام الكاش», GS6-05): the amount equal
 * to the expected one completes the collection; less is a shortfall owed by the driver, more a surplus handed over
 * in excess (kept apart, never netted; settled later in MW-4.4), and the store's driver managers are told. The
 * handover is posted to the merchant's book and audited.
 */
class ConfirmCashHandover
{
    use AsAction;

    /** 10,000,000.000 د.ل: no cash order comes near it. */
    private const int MAX_DIRHAM = 10_000_000_000;

    public function handle(User $actor, CashCollection $collection, Lyd $received): CashCollection
    {
        $collection->loadMissing('order');
        Gate::forUser($actor)->authorize('confirm', $collection);

        if ($received->isNegative()) {
            throw new FulfilmentRefusal(FulfilmentRefusalReason::AmountInvalid);
        }

        return DB::transaction(function () use ($actor, $collection, $received): CashCollection {
            $order = OrderLifecycle::lock($collection->order);
            $locked = CashCollection::query()->with(['driver', 'merchant'])->lockForUpdate()->findOrFail($collection->id);

            if ($locked->status !== CashCollectionStatus::AwaitingCash || $locked->driver === null) {
                throw new FulfilmentRefusal(FulfilmentRefusalReason::NotAwaitingCash);
            }

            $differences = $this->recordReceipt($locked, $actor, $received);
            $locked->setRelation('order', $order);

            CashLedger::handedToBranch($locked);
            OrderTimeline::record($order, OrderEventType::CashReceived, $actor, ['received_amount' => $received->dirham(), ...$differences]);
            FulfilmentAudit::record(AuditEvent::CashHandoverConfirmed, $actor, $locked->merchant, $locked, ['status' => CashCollectionStatus::AwaitingCash->value], [
                'status' => $locked->status->value, 'driver' => $locked->driver->public_id, 'expected_amount' => $locked->expected_amount, 'received_amount' => $locked->received_amount, ...$differences,
            ]);

            if ($locked->status === CashCollectionStatus::Discrepancy) {
                NotifyFulfilmentTeam::run($order, FulfilmentNotice::CashDiscrepancy, ['driver' => $locked->driver->public_id, 'amount' => $locked->differenceAmount(), ...$differences], MerchantPermission::DriversManage);
            }

            return $locked;
        });
    }

    /**
     * Saves the counted amount: a shortfall or a surplus, each ≥ 0 and never netted (MW4 QA M2).
     *
     * @return array{cash_shortfall: int, cash_surplus: int}
     */
    private function recordReceipt(CashCollection $locked, User $actor, Lyd $received): array
    {
        $expected = $locked->expected();
        $short = $expected->isGreaterThan($received) ? $expected->minus($received) : Lyd::zero();
        $over = $received->isGreaterThan($expected) ? $received->minus($expected) : Lyd::zero();
        $locked->forceFill([
            'received_amount' => $received->dirham(),
            'shortfall_amount' => $short->dirham(),
            'surplus_amount' => $over->dirham(),
            'status' => $short->isZero() && $over->isZero() ? CashCollectionStatus::Received : CashCollectionStatus::Discrepancy,
            'received_at' => now(),
            'received_by_id' => $actor->id,
        ])->save();

        return ['cash_shortfall' => $short->dirham(), 'cash_surplus' => $over->dirham()];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return ['received_amount' => ['required', function (string $attribute, mixed $value, Closure $fail): void {
            $amount = AmountInput::parse($value);

            if ($amount === null || $amount->isNegative()) {
                $fail(__('fulfilment.validation.received_amount.format'));
            } elseif ($amount->isGreaterThan(Lyd::ofDirham(self::MAX_DIRHAM))) {
                $fail(__('fulfilment.validation.received_amount.max'));
            }
        }]];
    }

    /**
     * Arabic-Indic digits («٣٣٠») and separators are read as typed (AmountInput).
     */
    public function prepareForValidation(ActionRequest $request): void
    {
        if ($request->has('received_amount')) {
            $request->merge(['received_amount' => AmountInput::normalize($request->input('received_amount'))]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function getValidationMessages(): array
    {
        return ['received_amount.required' => __('fulfilment.validation.received_amount.required')];
    }

    /**
     * @return array<string, string>
     */
    public function getValidationAttributes(): array
    {
        return ['received_amount' => __('fulfilment.attributes.received_amount')];
    }

    /**
     * «استلمت 3,410.00 د.ل كاملاً» or «المبلغ مختلف» (MW-4.3): «تم استلام الكاش», or «فرق في الكاش» recorded on the driver.
     */
    public function asController(ActionRequest $request, CashCollection $cashCollection): RedirectResponse
    {
        [$actor] = PortalContext::merchantStaff($request);
        $collection = $this->handle($actor, $cashCollection, AmountInput::parse($request->validated('received_amount')) ?? Lyd::zero());

        return DeliveryOutcome::flash($collection->status === CashCollectionStatus::Received ? 'cash_received' : 'cash_discrepancy', $collection->order, [
            'driver' => $collection->driver === null ? null : FulfilmentPresenter::driverRef($collection->driver),
            'expected_amount' => $collection->expected_amount,
            'received_amount' => $collection->received_amount,
            'cash_shortfall' => (int) $collection->shortfall_amount,
            'cash_surplus' => (int) $collection->surplus_amount,
        ]);
    }
}
