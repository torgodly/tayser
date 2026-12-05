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
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Settles a cash difference recorded against a driver, a shortfall or a surplus (MW-4.4 «تسوية فرق الكاش», 4160:69136):
 * handed over in cash, deducted by agreement, or a counting error (no money moves; the note says why). Recorded once,
 * append-only, for the size of the difference (≥ 0), posted to the store's book in the same transaction
 * (LedgerPostings::driverCashSettled: a counting error corrects cash on hand, as a cash handover does) and audited
 * with the actor's name («يُسجَّل في السجل باسمك»).
 */
class SettleDriverCashDifference
{
    use AsAction;

    public function handle(User $actor, CashCollection $collection, CashSettlementMethod $method, ?string $note = null): DriverCashSettlement
    {
        Gate::forUser($actor)->authorize('settle', $collection);
        $note = $note === null || trim($note) === '' ? null : mb_substr(trim($note), 0, 500);

        if ($note === null && $method->needsNote()) {
            throw new FulfilmentRefusal(FulfilmentRefusalReason::NoteRequired);
        }

        try {
            return DB::transaction(function () use ($actor, $collection, $method, $note): DriverCashSettlement {
                $locked = CashCollection::query()->with(['driver', 'merchant', 'settlement'])->lockForUpdate()->findOrFail($collection->id);

                if ($locked->status !== CashCollectionStatus::Discrepancy || $locked->driver === null) {
                    throw new FulfilmentRefusal(FulfilmentRefusalReason::NoDiscrepancy);
                }

                if ($locked->settlement !== null) {
                    throw new FulfilmentRefusal(FulfilmentRefusalReason::AlreadySettled);
                }

                $settlement = $this->record($actor, $locked, $method, $note);
                PostLedgerEvent::run(LedgerPostings::driverCashSettled(
                    $locked->merchant, $settlement, $locked->driver, $locked->signedDifference(), $method !== CashSettlementMethod::DeductedByAgreement, CarbonImmutable::now(),
                ));

                FulfilmentAudit::record(AuditEvent::DriverCashSettled, $actor, $locked->merchant, $locked, [], [
                    'driver' => $locked->driver->public_id, 'amount' => $settlement->amount, 'method' => $method->value,
                    'cash_shortfall' => (int) $locked->shortfall_amount, 'cash_surplus' => (int) $locked->surplus_amount,
                ], $note);

                return $settlement;
            });
        } catch (UniqueConstraintViolationException) {
            throw new FulfilmentRefusal(FulfilmentRefusalReason::AlreadySettled);
        }
    }

    /**
     * The append-only settlement row, for the size of the difference (≥ 0).
     */
    private function record(User $actor, CashCollection $locked, CashSettlementMethod $method, ?string $note): DriverCashSettlement
    {
        $settlement = new DriverCashSettlement;
        $settlement->forceFill([
            'cash_collection_id' => $locked->id,
            'driver_id' => $locked->driver_id,
            'amount' => $locked->differenceAmount(),
            'method' => $method,
            'note' => $note,
            'settled_by_id' => $actor->id,
        ])->save();

        return $settlement;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'method' => ['required', 'string', Rule::enum(CashSettlementMethod::class)],
            'note' => ['nullable', 'required_if:method,'.CashSettlementMethod::CountingError->value, 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function getValidationMessages(): array
    {
        return [
            'method.required' => __('fulfilment.validation.method.required'),
            'method.enum' => __('fulfilment.validation.method.required'),
            'note.required_if' => __('fulfilment.validation.note.counting_error'),
            'note.max' => __('fulfilment.validation.note.max'),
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

        return DeliveryOutcome::flash('settled', null, [
            'method' => $settlement->method->value,
            'amount' => $settlement->amount,
            'cash_shortfall' => (int) $cashCollection->shortfall_amount,
            'cash_surplus' => (int) $cashCollection->surplus_amount,
        ]);
    }
}
