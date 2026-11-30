<?php

declare(strict_types=1);

namespace App\Notifications\Fulfilment;

use App\Enums\Fulfilment\FulfilmentNotice;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * An in-app notice to merchant staff about a delivery or its cash (MW-1.3): the customer chose
 * an alternative, a choice or pickup window lapsed, a cash difference, a driver text that failed.
 * It carries public ids, the reference and the masked customer name only. Queued after commit.
 */
class FulfilmentNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<string, int|string|null>  $subject
     */
    public function __construct(
        public readonly FulfilmentNotice $notice,
        public readonly array $subject,
        public readonly CarbonImmutable $occurredAt,
    ) {
        $this->afterCommit();
    }

    /**
     * Needs the order's customer loaded.
     *
     * @param  array<string, int|string|null>  $extra
     */
    public static function about(FulfilmentNotice $notice, Order $order, array $extra = []): self
    {
        return new self($notice, [
            'order' => $order->public_id,
            'reference' => $order->reference,
            'customer' => $order->customer->shopperDisplayName(),
            'customer_gender' => $order->customer->gender?->value,
            ...$extra,
        ], CarbonImmutable::now());
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{notice: string, subject: array<string, int|string|null>, occurred_at: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'notice' => $this->notice->value,
            'subject' => $this->subject,
            'occurred_at' => $this->occurredAt->toIso8601String(),
        ];
    }
}
