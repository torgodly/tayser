<?php

declare(strict_types=1);

namespace App\Actions\Activation;

use App\Enums\Activation\ActivationAlert;
use App\Models\ActivationRequest;
use App\Models\Customer;
use App\Notifications\Activation\ActivationRequestNotification;
use App\States\Activation\AwaitingCustomer;
use App\Support\Activation\LockedActivation;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Customer step (GS2-04): the customer accepts the available amount computed on the bank's salary,
 * and the activation the officer approved becomes final.
 */
class AcceptBankSalary
{
    use AsAction;

    public function handle(Customer $customer, ActivationRequest $request): ActivationRequest
    {
        if ($request->customer_id !== $customer->id) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($request): ActivationRequest {
            $locked = CompleteActivation::run(LockedActivation::in($request, AwaitingCustomer::class), null);
            $locked->assignedTo?->notify(ActivationRequestNotification::about(ActivationAlert::CustomerResponded, $locked));

            return $locked;
        });
    }
}
