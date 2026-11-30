<?php

declare(strict_types=1);

namespace App\States\Orders\Transitions;

use App\Models\Order;
use Spatie\ModelStates\DefaultTransition;

/**
 * preparing → cancelled_by_customer: only for an order the store started preparing before the
 * customer answered its partial acceptance (`customer_decision_by` still set, see
 * PrepareBeforeCustomerConfirms); the customer may still cancel it within the 24 hours.
 */
class CancelBeforeCustomerConfirmed extends DefaultTransition
{
    public function canTransition(): bool
    {
        return $this->model instanceof Order && $this->model->customer_decision_by !== null;
    }
}
