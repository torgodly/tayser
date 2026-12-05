<?php

declare(strict_types=1);

namespace App\Support\Replacements;

use App\Models\PickupCode;
use App\Models\ReplacementRequest;

/**
 * The dated facts of a replacement request's side panel (MW-5.1): the description, the delivery and the 7-day window,
 * the plan that does not change, who answered and when, the inspection, the replacement, and Tayser's escalation,
 * dispute and arbitration.
 */
final class ReplacementPanelFacts
{
    /**
     * @return array<string, mixed>
     */
    public static function of(ReplacementRequest $request): array
    {
        $order = $request->order;

        return [
            'defect_description' => $request->defect_description,
            'category' => $request->variant->product->category->name(),
            'delivered_at' => $request->delivered_at->toIso8601String(),
            'window_day' => $request->windowDay(),
            'window_days' => ReplacementRequest::WINDOW_DAYS,
            'delivery_address' => $order->delivery_address,
            'plan' => $order->plan_months === null ? null : ['months' => $order->plan_months->value, 'monthly_amount' => $request->item->monthly_amount ?? $order->monthly_amount],
            'line_amount' => $request->item->line_amount,
            'inspection_method' => $request->inspection_method?->value,
            'accepted_at' => $request->accepted_at?->toIso8601String(),
            'received_at' => $request->received_at?->toIso8601String(),
            'decided_at' => $request->decided_at?->toIso8601String(),
            'supplier_ordered_at' => $request->supplier_ordered_at?->toIso8601String(),
            'supplier_days' => ReplacementRequest::SUPPLIER_DAYS,
            'replacement_ready_at' => $request->replacement_ready_at?->toIso8601String(),
            'replacement_branch' => $request->replacementBranch === null ? null : ['public_id' => $request->replacementBranch->public_id, 'name' => $request->replacementBranch->name],
            'code_length' => PickupCode::length(),
            'code_locked_until' => $request->isCodeLocked(now()) ? $request->handover_locked_until?->toIso8601String() : null,
            'escalated_at' => $request->escalated_at?->toIso8601String(),
            'disputed_at' => $request->disputed_at?->toIso8601String(),
            'dispute_note' => $request->dispute_note,
            'dispute_by' => $request->dispute_by?->toIso8601String(),
            'arbitration_note' => $request->arbitration_note,
            'arbitrated_at' => $request->arbitrated_at?->toIso8601String(),
        ];
    }
}
