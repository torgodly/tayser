<?php

declare(strict_types=1);

namespace App\Data\LimitIncrease;

use App\Models\LimitIncreaseRequest;
use App\Support\LimitIncrease\LimitIncreaseMath;
use App\Support\Money\Lyd;
use Carbon\CarbonInterface;

/**
 * A request in the bank's queue (B-4.0): the store, the customer, the limit it would reach, the
 * deduction ratio now and after the increase (e.g. 33% → 58%), whether the officer may decide alone,
 * and the 48-hour countdown. A decided request shows the ratios the bank applied.
 */
final readonly class BankLimitIncreaseRow
{
    public function __construct(
        public LimitIncreaseRequest $request,
        public int $ratioBeforeBps,
        public int $ratioAfterBps,
        public ?Lyd $limitBefore,
        public ?Lyd $limitAfter,
        public ?int $secondsRemaining,
    ) {}

    public static function present(LimitIncreaseRequest $request, CarbonInterface $now): self
    {
        $customer = $request->customer;

        if ($request->status->isApproved()) {
            return new self($request, (int) $request->previous_ratio_bps, (int) $request->approved_ratio_bps, null, null, null);
        }

        $after = LimitIncreaseMath::ratioAfterBps($customer, $request->requestedIncrease());
        $open = $request->status->isOpen();

        return new self(
            $request,
            LimitIncreaseMath::currentRatioBps($customer),
            $after,
            $open ? $customer->monthlyLimit() : null,
            $open ? LimitIncreaseMath::limitAt($customer, $after) : null,
            $request->secondsRemaining($now),
        );
    }

    public function withinOfficerAuthority(): bool
    {
        return $this->ratioAfterBps <= $this->request->bank->officer_limit_ratio_bps;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $request = $this->request;

        return [
            'public_id' => $request->public_id,
            'reference' => $request->reference,
            'status' => $request->status->getValue(),
            'status_label' => $request->status->label(),
            'merchant' => $request->merchant->displayName(),
            'customer' => ['public_id' => $request->customer->public_id, 'name' => $request->customer->name],
            'requested_amount' => $request->requested_amount,
            'approved_amount' => $request->approved_amount,
            'limit_before_amount' => $this->limitBefore?->dirham(),
            'limit_after_amount' => $this->limitAfter?->dirham(),
            'ratio_before_bps' => $this->ratioBeforeBps,
            'ratio_after_bps' => $this->ratioAfterBps,
            'within_officer_authority' => $this->withinOfficerAuthority(),
            'bank_deadline_at' => $request->bank_deadline_at?->toIso8601String(),
            'seconds_remaining' => $this->secondsRemaining,
        ];
    }
}
