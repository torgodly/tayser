<?php

declare(strict_types=1);

namespace App\Actions\Activation;

use App\Enums\Activation\ActivationAlert;
use App\Enums\Governance\AuditEvent;
use App\Models\ActivationRequest;
use App\Models\Customer;
use App\Notifications\Activation\ActivationRequestNotification;
use App\States\Activation\AwaitingCustomer;
use App\States\Activation\UnderReview;
use App\Support\Activation\ActivationAudit;
use App\Support\Activation\LockedActivation;
use App\Support\Money\Lyd;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Customer step (GS2-04): instead of accepting the bank's salary, the customer corrects the salary
 * they declared. The request is matched again and goes back to the officer, whose 24-hour clock
 * resumes where it stopped.
 */
class CorrectDeclaredSalary
{
    use AsAction;

    public function handle(Customer $customer, ActivationRequest $request, Lyd $salary): ActivationRequest
    {
        if ($request->customer_id !== $customer->id) {
            throw new AuthorizationException;
        }

        if (! $salary->isGreaterThan(Lyd::zero())) {
            throw new InvalidArgumentException('The corrected salary must be positive.');
        }

        return DB::transaction(function () use ($customer, $request, $salary): ActivationRequest {
            $locked = LockedActivation::in($request, AwaitingCustomer::class);
            RematchActivationRequest::run($locked, $locked->submission()->withDeclaredSalary($salary));
            $locked->resumeDeadline();
            $locked->status->transitionTo(UnderReview::class);
            $customer->forceFill(['declared_salary_amount' => $salary->dirham()])->save();

            ActivationAudit::record(AuditEvent::ActivationSalaryCorrected, null, $locked, AwaitingCustomer::$name, after: ['match_outcome' => $locked->match_outcome->value]);
            $locked->assignedTo?->notify(ActivationRequestNotification::about(ActivationAlert::CustomerResponded, $locked));

            return $locked;
        });
    }
}
