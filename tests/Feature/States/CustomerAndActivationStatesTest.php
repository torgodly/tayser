<?php

declare(strict_types=1);

use App\Models\ActivationRequest;
use App\Models\Customer;
use App\States\Activation\Activated;
use App\States\Activation\ActivationStatus;
use App\States\Activation\AwaitingCustomer;
use App\States\Activation\AwaitingDocument;
use App\States\Activation\Rejected;
use App\States\Activation\Submitted;
use App\States\Activation\UnderReview;
use App\States\Customers\Active;
use App\States\Customers\CustomerStatus;
use App\States\Customers\Frozen;
use App\States\Customers\PendingActivation;
use App\States\Customers\Registered;
use App\States\Customers\Rejected as CustomerRejected;
use App\States\Customers\Suspended;
use Spatie\ModelStates\Exceptions\CouldNotPerformTransition;

it('allows exactly the customer transitions of the lifecycle', function (): void {
    $allowed = collect([Registered::class, PendingActivation::class, Active::class, CustomerRejected::class, Suspended::class, Frozen::class])
        ->mapWithKeys(fn (string $state): array => [$state::$name => CustomerStatus::config()->transitionableStates($state::$name)])
        ->map(fn (array $targets): array => collect($targets)->sort()->values()->all())
        ->all();

    expect($allowed)->toBe([
        'registered' => ['pending_activation'],
        'pending_activation' => ['active', 'rejected'],
        'active' => ['frozen', 'suspended'],
        'rejected' => ['pending_activation'],
        'suspended' => ['active', 'frozen'],
        'frozen' => ['active', 'suspended'],
    ])->and(CustomerStatus::getStateMapping()->keys()->sort()->values()->all())->toBe(['active', 'frozen', 'pending_activation', 'registered', 'rejected', 'suspended']);
});

it('allows exactly the activation request transitions', function (): void {
    $allowed = collect([Submitted::class, UnderReview::class, AwaitingDocument::class, AwaitingCustomer::class, Activated::class, Rejected::class])
        ->mapWithKeys(fn (string $state): array => [$state::$name => ActivationStatus::config()->transitionableStates($state::$name)])
        ->map(fn (array $targets): array => collect($targets)->sort()->values()->all())
        ->all();

    expect($allowed)->toBe([
        'submitted' => ['under_review'],
        'under_review' => ['activated', 'awaiting_customer', 'awaiting_document', 'rejected'],
        'awaiting_document' => ['under_review'],
        'awaiting_customer' => ['activated', 'under_review'],
        'activated' => [],
        'rejected' => ['under_review'],
    ])->and(ActivationStatus::openValues())->toBe(['submitted', 'under_review', 'awaiting_document', 'awaiting_customer']);
});

it('refuses an illegal jump such as registered straight to active', function (): void {
    $customer = Customer::factory()->create();

    expect(fn () => $customer->status->transitionTo(Active::class))->toThrow(CouldNotPerformTransition::class)
        ->and($customer->refresh()->status)->toBeInstanceOf(Registered::class);

    $request = ActivationRequest::factory()->create();
    expect(fn () => $request->status->transitionTo(Activated::class))->toThrow(CouldNotPerformTransition::class);
});

it('returns a cleared freeze to the status it froze, so a bank suspension survives a Tayser freeze (QA M1)', function (string $from, string $other): void {
    $customer = Customer::factory()->active()->create();
    if ($from === Suspended::class) {
        $customer->status->transitionTo(Suspended::class);
    }

    $customer->status->transitionTo(Frozen::class);

    expect($customer->refresh()->status_before_freeze)->toBe($from::$name)
        ->and(fn () => $customer->status->transitionTo($other))->toThrow(CouldNotPerformTransition::class)
        ->and($customer->refresh()->status)->toBeInstanceOf(Frozen::class);

    $customer->status->transitionTo($from);

    expect($customer->refresh()->status)->toBeInstanceOf($from)
        ->and($customer->status_before_freeze)->toBeNull();
})->with([
    'frozen while active' => [Active::class, Suspended::class],
    'frozen while suspended' => [Suspended::class, Active::class],
]);
