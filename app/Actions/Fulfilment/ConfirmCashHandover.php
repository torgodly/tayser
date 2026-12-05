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
use App\Support\Money\Lyd;
use App\Support\Orders\OrderLifecycle;
use App\Support\Orders\OrderTimeline;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * The branch counts the cash the driver brings (MW-4.3 «استلام الكاش», GS6-05): the amount equal
 * to the expected one completes the collection; any other amount is recorded as a difference
 * against the driver (settled later in MW-4.4) and the store's driver managers are told. The
 * handover is posted to the merchant's book and audited.
 */
class ConfirmCashHandover
{
    use AsAction;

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

            $difference = $locked->expected()->minus($received);
            $locked->forceFill([
                'received_amount' => $received->dirham(),
                'difference_amount' => $difference->dirham(),
                'status' => $difference->isZero() ? CashCollectionStatus::Received : CashCollectionStatus::Discrepancy,
                'received_at' => now(),
                'received_by_id' => $actor->id,
            ])->save();
            $locked->setRelation('order', $order);

            CashLedger::handedToBranch($locked);
            OrderTimeline::record($order, OrderEventType::CashReceived, $actor, ['received_amount' => $received->dirham(), 'difference_amount' => $difference->dirham()]);
            FulfilmentAudit::record(AuditEvent::CashHandoverConfirmed, $actor, $locked->merchant, $locked, ['status' => CashCollectionStatus::AwaitingCash->value], [
                'status' => $locked->status->value, 'driver' => $locked->driver->public_id, 'expected_amount' => $locked->expected_amount, 'received_amount' => $locked->received_amount,
            ]);

            if (! $difference->isZero()) {
                NotifyFulfilmentTeam::run($order, FulfilmentNotice::CashDiscrepancy, ['driver' => $locked->driver->public_id, 'difference_amount' => $difference->dirham()], MerchantPermission::DriversManage);
            }

            return $locked;
        });
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return ['received_amount' => ['required', 'decimal:0,3', 'min:0', 'max:10000000']];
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
        $collection = $this->handle($actor, $cashCollection, Lyd::of((string) $request->validated('received_amount')));

        return DeliveryOutcome::flash($collection->status === CashCollectionStatus::Received ? 'cash_received' : 'cash_discrepancy', $collection->order, [
            'driver' => $collection->driver === null ? null : FulfilmentPresenter::driverRef($collection->driver),
            'expected_amount' => $collection->expected_amount,
            'received_amount' => $collection->received_amount,
            'difference_amount' => $collection->difference_amount,
        ]);
    }
}
