<?php

declare(strict_types=1);

use App\Enums\Fulfilment\CashCollectionStatus;
use App\Enums\Fulfilment\CashSettlementMethod;
use App\Enums\Fulfilment\DeliveryAlternative;
use App\Enums\Fulfilment\DeliveryBoardTab;
use App\Enums\Fulfilment\DeliveryFailureReason;
use App\Enums\Fulfilment\DeliverySmsStatus;
use App\Enums\Fulfilment\DriverStatus;
use App\Enums\Fulfilment\FulfilmentNotice;
use App\Enums\Fulfilment\FulfilmentRefusalReason;
use App\Models\Delivery;
use App\Models\DriverCashSettlement;
use App\States\Fulfilment\DeliveryStatus\Assigned;
use App\States\Fulfilment\DeliveryStatus\AwaitingDriver;
use App\States\Fulfilment\DeliveryStatus\Delivered;
use App\States\Fulfilment\DeliveryStatus\DeliveryStatus;
use App\States\Fulfilment\DeliveryStatus\Failed;
use App\States\Fulfilment\DeliveryStatus\Rescheduled;
use App\States\Fulfilment\DeliveryStatus\Returned;
use App\States\Fulfilment\DeliveryStatus\WithDriver;

it('allows only the documented delivery transitions', function (string $from, string $to, bool $allowed): void {
    $attempt = Delivery::factory()->make(['status' => $from]);

    expect($attempt->status->canTransitionTo($to))->toBe($allowed);
})->with([
    'awaiting → assigned' => [AwaitingDriver::class, Assigned::class, true],
    'awaiting → with driver' => [AwaitingDriver::class, WithDriver::class, false],
    'awaiting → returned' => [AwaitingDriver::class, Returned::class, true],
    'assigned → with driver' => [Assigned::class, WithDriver::class, true],
    'assigned → awaiting (unassigned)' => [Assigned::class, AwaitingDriver::class, true],
    'assigned → delivered' => [Assigned::class, Delivered::class, false],
    'with driver → delivered' => [WithDriver::class, Delivered::class, true],
    'with driver → failed' => [WithDriver::class, Failed::class, true],
    'with driver → awaiting' => [WithDriver::class, AwaitingDriver::class, false],
    'failed → rescheduled' => [Failed::class, Rescheduled::class, true],
    'failed → returned' => [Failed::class, Returned::class, true],
    'failed → delivered' => [Failed::class, Delivered::class, false],
    'delivered → failed' => [Delivered::class, Failed::class, false],
    'rescheduled → assigned' => [Rescheduled::class, Assigned::class, false],
    'returned → assigned' => [Returned::class, Assigned::class, false],
]);

it('labels every delivery status and fulfilment enum in Arabic and English', function (): void {
    $labels = [
        ...collect(DeliveryStatus::all())->map(fn (string $state): string => $state::$name)->map(fn (string $name): string => "fulfilment.enums.delivery_status.{$name}")->values()->all(),
    ];

    foreach ([DriverStatus::class, DeliverySmsStatus::class, DeliveryFailureReason::class, DeliveryAlternative::class, CashCollectionStatus::class, CashSettlementMethod::class, DeliveryBoardTab::class, FulfilmentNotice::class] as $enum) {
        foreach ($enum::cases() as $case) {
            expect($case->label('ar'))->not->toStartWith('fulfilment.')->and($case->label('en'))->not->toStartWith('fulfilment.');
        }
    }

    foreach ($labels as $key) {
        expect(__($key, [], 'ar'))->not->toBe($key)->and(__($key, [], 'en'))->not->toBe($key);
    }

    foreach (FulfilmentRefusalReason::cases() as $reason) {
        expect(__("fulfilment.refusals.{$reason->value}", [], 'ar'))->not->toStartWith('fulfilment.')
            ->and(__("fulfilment.refusals.{$reason->value}", [], 'en'))->not->toStartWith('fulfilment.');
    }
});

it('keeps cash settlements append-only', function (): void {
    $settlement = DriverCashSettlement::factory()->create();

    expect(fn () => $settlement->forceFill(['amount' => 1])->save())->toThrow(LogicException::class)
        ->and(fn () => $settlement->delete())->toThrow(LogicException::class);
});
