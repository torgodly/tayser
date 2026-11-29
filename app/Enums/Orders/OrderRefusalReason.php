<?php

declare(strict_types=1);

namespace App\Enums\Orders;

/**
 * Every expected refusal of the Orders and Sales domains. Messages live in
 * `lang/{ar,en}/orders.php` under `refusals.<value>`; `over_limit` is docs/domain.md §8.1.
 */
enum OrderRefusalReason: string
{
    case CartEmpty = 'cart_empty';
    case QuantityInvalid = 'quantity_invalid';
    case ProductUnavailable = 'product_unavailable';
    case BundleOptionsInvalid = 'bundle_options_invalid';
    case StoreUnavailable = 'store_unavailable';
    case StoreSuspended = 'store_suspended';
    case InstallmentSellingSuspended = 'installment_selling_suspended';
    case OneBranchPerStore = 'one_branch_per_store';
    case CartChanged = 'cart_changed';
    case CashNotAvailable = 'cash_not_available';
    case InstallmentsNotAvailable = 'installments_not_available';
    case PlanNotOffered = 'plan_not_offered';
    case OverLimit = 'over_limit';
    case CustomerBlocked = 'customer_blocked';
    case ActivationRequired = 'activation_required';
    case ActivationRejected = 'activation_rejected';
    case NotYourCheckout = 'not_your_checkout';
    case CheckoutNotOpen = 'checkout_not_open';
    case TransitionNotAllowed = 'transition_not_allowed';
    case DeadlinePassed = 'deadline_passed';
    case OrderOnHold = 'order_on_hold';
    case HoldNotCleared = 'hold_not_cleared';
    case ItemNotInOrder = 'item_not_in_order';
    case PartialNeedsBoth = 'partial_needs_both';
    case NoteRequired = 'note_required';
    case ReasonNotAllowed = 'reason_not_allowed';
    case BranchNotEligible = 'branch_not_eligible';
    case SessionNotOpen = 'session_not_open';
    case LinkCodeInvalid = 'link_code_invalid';
    case CustomerNotLinked = 'customer_not_linked';

    public function field(): string
    {
        return match ($this) {
            self::NoteRequired, self::ReasonNotAllowed => 'reason',
            self::PlanNotOffered => 'plan_months',
            self::LinkCodeInvalid => 'code',
            default => 'order',
        };
    }
}
