<?php

declare(strict_types=1);

namespace App\Actions\Replacements;

use App\Enums\Replacements\ReplacementMessage;
use App\Enums\Replacements\ReplacementNotice;
use App\Enums\Replacements\ReplacementRefusalReason;
use App\Exceptions\Replacements\ReplacementRefusal;
use App\Models\Customer;
use App\Models\ReplacementRequest;
use App\States\Replacements\ReplacementStatus\Disputed;
use App\States\Replacements\ReplacementStatus\Rejected;
use App\Support\Replacements\ReplacementLifecycle;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Customer step: disputes the store's rejection with Tayser's support within 48 hours (GS10-02), with an optional
 * note. Not after a referral to the agent's warranty, nor after Tayser already ruled. Support reviews it within 2
 * business days and the store is told.
 */
class DisputeReplacementRejection
{
    use AsAction;

    public function handle(Customer $customer, ReplacementRequest $request, ?string $note = null): ReplacementRequest
    {
        if ($request->customer_id !== $customer->id) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($request, $note): ReplacementRequest {
            $locked = ReplacementLifecycle::lock($request);
            ReplacementLifecycle::ensureIn($locked, [Rejected::class], Disputed::class);

            if ($locked->rejection_reason?->disputable() !== true || $locked->arbitration_decision !== null) {
                throw new ReplacementRefusal(ReplacementRefusalReason::NotDisputable);
            }

            if ($locked->dispute_by === null || $locked->dispute_by->isPast()) {
                throw new ReplacementRefusal(ReplacementRefusalReason::DisputeWindowClosed);
            }

            $note = $note === null || trim($note) === '' ? null : mb_substr(trim($note), 0, 1000);
            ReplacementLifecycle::move($locked, Disputed::class, ['disputed_at' => now(), 'dispute_note' => $note, 'closed_at' => null]);
            NotifyReplacementTeam::run($locked, ReplacementNotice::Disputed);
            NotifyReplacementCustomer::run($locked, ReplacementMessage::DisputeReceived);

            return $locked;
        });
    }
}
