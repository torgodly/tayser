<?php

declare(strict_types=1);

namespace App\Actions\Fulfilment;

use App\Actions\Ledger\PostLedgerEvent;
use App\Enums\Fulfilment\CashCollectionStatus;
use App\Enums\Fulfilment\CashSettlementMethod;
use App\Enums\Fulfilment\FulfilmentRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Exceptions\Fulfilment\FulfilmentRefusal;
use App\Http\Portals\PortalContext;
use App\Models\CashCollection;
use App\Models\DriverCashSettlement;
use App\Models\User;
use App\Support\Fulfilment\DeliveryOutcome;
use App\Support\Fulfilment\FulfilmentAudit;
use App\Support\Ledger\LedgerPostings;
use App\Support\Money\Lyd;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Settles a cash difference recorded against a driver (MW-4.4 «تسوية فرق الكاش»): handed over
 * later, or deducted by agreement. Recorded once, append-only, posted to the store's book in the
 * same transaction (LedgerPostings::driverCashSettled) and audited with the actor's name
 * («يُسجَّل في السجل باسمك»).
 */
class SettleDriverCashDifference
{
    use AsAction;

    public function handle(User $actor, CashCollection $collection, CashSettlementMethod $method, ?string $note = null): DriverCashSettlement
    {
        Gate::forUser($actor)->authorize('settle', $collection);
        $note = $note === null || trim($note) === '' ? null : mb_substr(trim($note), 0, 500);

        try {
            return DB::transaction(function () use ($actor, $collection, $method, $note): DriverCashSettlement {
                $locked = CashCollection::query()->with(['driver', 'merchant', 'settlement'])->lockForUpdate()->findOrFail($collection->id);

                if ($locked->status !== CashCollectionStatus::Discrepancy || $locked->driver === null) {
                    throw new FulfilmentRefusal(FulfilmentRefusalReason::NoDiscrepancy);
                }

                if ($locked->settlement !== null) {
                    throw new FulfilmentRefusal(FulfilmentRefusalReason::AlreadySettled);
                }

                $settlement = new DriverCashSettlement;
                $settlement->forceFill([
                    'cash_collection_id' => $locked->id,
                    'driver_id' => $locked->driver->id,
                    'amount' => (int) $locked->difference_amount,
                    'method' => $method,
                    'note' => $note,
                    'settled_by_id' => $actor->id,
                ])->save();
                PostLedgerEvent::run(LedgerPostings::driverCashSettled(
                    $locked->merchant, $settlement, $locked->driver, Lyd::ofDirham($settlement->amount), $method === CashSettlementMethod::HandedOver, CarbonImmutable::now(),
                ));

                FulfilmentAudit::record(AuditEvent::DriverCashSettled, $actor, $locked->merchant, $locked, [], [
                    'driver' => $locked->driver->public_id, 'amount' => $settlement->amount, 'method' => $method->value,
                ], $note);

                return $settlement;
            });
        } catch (UniqueConstraintViolationException) {
            throw new FulfilmentRefusal(FulfilmentRefusalReason::AlreadySettled);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'method' => ['required', 'string', Rule::enum(CashSettlementMethod::class)],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function getValidationAttributes(): array
    {
        return ['method' => __('fulfilment.attributes.method'), 'note' => __('fulfilment.attributes.note')];
    }

    /**
     * «تأكيد التسوية» (MW-4.4 «تسوية فرق الكاش»): saved to the audit log with the actor's name.
     */
    public function asController(ActionRequest $request, CashCollection $cashCollection): RedirectResponse
    {
        [$actor] = PortalContext::merchantStaff($request);
        $note = $request->validated('note');
        $settlement = $this->handle($actor, $cashCollection, CashSettlementMethod::from($request->string('method')->toString()), is_string($note) ? $note : null);

        return DeliveryOutcome::flash('settled', null, ['method' => $settlement->method->value, 'amount' => $settlement->amount]);
    }
}
