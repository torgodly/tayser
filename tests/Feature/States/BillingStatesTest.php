<?php

declare(strict_types=1);

use App\Models\MerchantPayment;
use App\Models\TayserInvoice;
use App\States\Billing\InvoiceStatus;
use App\States\Billing\Issued;
use App\States\Billing\NotFound;
use App\States\Billing\Overdue;
use App\States\Billing\Paid;
use App\States\Billing\PaymentStatus;
use App\States\Billing\PendingVerification;
use App\States\Billing\Upcoming;
use App\States\Billing\Verified;
use Illuminate\Support\Arr;
use Spatie\ModelStates\Exceptions\CouldNotPerformTransition;

it('allows exactly the invoice transitions: upcoming → issued → overdue → paid', function (): void {
    $allowed = collect([Upcoming::class, Issued::class, Overdue::class, Paid::class])
        ->mapWithKeys(fn (string $state): array => [$state::$name => collect(InvoiceStatus::config()->transitionableStates($state::$name))->sort()->values()->all()])
        ->all();

    expect($allowed)->toBe([
        'upcoming' => ['issued'],
        'issued' => ['overdue', 'paid'],
        'overdue' => ['paid'],
        'paid' => [],
    ]);
});

it('allows exactly the payment transitions', function (): void {
    $allowed = collect([PendingVerification::class, Verified::class, NotFound::class])
        ->mapWithKeys(fn (string $state): array => [$state::$name => collect(PaymentStatus::config()->transitionableStates($state::$name))->sort()->values()->all()])
        ->all();

    expect($allowed)->toBe([
        'pending_verification' => ['not_found', 'verified'],
        'verified' => [],
        'not_found' => ['pending_verification', 'verified'],
    ]);
});

it('refuses illegal transitions', function (): void {
    expect(fn () => TayserInvoice::factory()->paid()->create()->status->transitionTo(Overdue::class))->toThrow(CouldNotPerformTransition::class)
        ->and(fn () => TayserInvoice::factory()->upcoming()->create()->status->transitionTo(Paid::class))->toThrow(CouldNotPerformTransition::class)
        ->and(fn () => MerchantPayment::factory()->unapplied()->create()->status->transitionTo(PendingVerification::class))->toThrow(CouldNotPerformTransition::class);
});

it('has every billing text in Arabic and English', function (): void {
    $keys = fn (string $locale): array => collect(Arr::dot(require lang_path("{$locale}/billing.php")))->keys()->sort()->values()->all();

    expect($keys('ar'))->toBe($keys('en'));
});

it('labels every status in both languages', function (): void {
    foreach ([...InvoiceStatus::getStateMapping()->keys(), ...PaymentStatus::getStateMapping()->keys()] as $value) {
        expect(trans()->has("billing.enums.invoice_status.{$value}", 'ar') || trans()->has("billing.enums.payment_status.{$value}", 'ar'))->toBeTrue()
            ->and(trans()->has("billing.enums.invoice_status.{$value}", 'en') || trans()->has("billing.enums.payment_status.{$value}", 'en'))->toBeTrue();
    }
});
