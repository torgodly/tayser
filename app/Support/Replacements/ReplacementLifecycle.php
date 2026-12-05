<?php

declare(strict_types=1);

namespace App\Support\Replacements;

use App\Enums\Replacements\ReplacementRefusalReason;
use App\Exceptions\Replacements\ReplacementRefusal;
use App\Models\ReplacementRequest;
use App\States\Replacements\ReplacementStatus\ReplacementStatus;

/**
 * The steps every replacement transition shares (ADR 0006 Replacements): lock the request row first (the domain's
 * lock order: the request, then the branch-stock row it reserves or commits through StockLedger), refuse a move the
 * state machine does not allow from where the request is, and move it with its new facts in one save.
 */
final class ReplacementLifecycle
{
    /**
     * The request, locked for the rest of the transaction, with what decisions need.
     */
    public static function lock(ReplacementRequest $request): ReplacementRequest
    {
        return ReplacementRequest::query()
            ->with(['merchant', 'branch', 'customer', 'order', 'item', 'variant.product'])
            ->lockForUpdate()
            ->findOrFail($request->id);
    }

    /**
     * @param  list<class-string<ReplacementStatus>>  $from
     * @param  class-string<ReplacementStatus>  $to
     */
    public static function ensureIn(ReplacementRequest $request, array $from, string $to): void
    {
        $inAllowed = array_filter($from, fn (string $state): bool => $request->status instanceof $state) !== [];

        if (! $inAllowed || ! $request->status->canTransitionTo($to)) {
            throw new ReplacementRefusal(ReplacementRefusalReason::TransitionNotAllowed, ['status' => $request->status->label()]);
        }
    }

    /**
     * A request still waiting for the store's first answer can no longer be answered once its 2 business days are over
     * (the deadline job escalates it to Tayser).
     */
    public static function ensureAnswerable(ReplacementRequest $request): void
    {
        if ($request->status->awaitsReply() && $request->respond_by->isPast()) {
            throw new ReplacementRefusal(ReplacementRefusalReason::DeadlinePassed);
        }
    }

    /**
     * @param  class-string<ReplacementStatus>  $to
     * @param  array<string, mixed>  $facts
     */
    public static function move(ReplacementRequest $request, string $to, array $facts = []): ReplacementRequest
    {
        if (! $request->status->canTransitionTo($to)) {
            throw new ReplacementRefusal(ReplacementRefusalReason::TransitionNotAllowed, ['status' => $request->status->label()]);
        }

        $request->forceFill($facts);
        $request->status->transitionTo($to);

        return $request;
    }
}
