<?php

declare(strict_types=1);

namespace App\Notifications\Orders;

use App\Enums\Orders\OrderNotice;
use App\Models\Order;
use App\Models\SaleSession;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * An in-app notice to merchant staff about an order (new with its deadline, 2 hours left,
 * auto-rejected, cancelled by the customer) or an in-store sale. It carries public ids, the
 * reference and the masked customer name only. Queued after the transaction commits.
 */
class OrderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<string, int|string|null>  $subject
     */
    public function __construct(
        public readonly OrderNotice $notice,
        public readonly array $subject,
        public readonly CarbonImmutable $occurredAt,
    ) {
        $this->afterCommit();
    }

    /**
     * Needs the order's customer loaded.
     */
    public static function about(OrderNotice $notice, Order $order): self
    {
        return new self($notice, [
            'order' => $order->public_id,
            'reference' => $order->reference,
            'customer' => $order->customer->shopperDisplayName(),
            'customer_gender' => $order->customer->gender?->value,
            'respond_by' => $order->respond_by->toIso8601String(),
            'reason' => ($order->rejection_reason ?? $order->hold_reason)?->value,
        ], CarbonImmutable::now());
    }

    public static function aboutSale(OrderNotice $notice, SaleSession $session): self
    {
        return new self($notice, [
            'sale_session' => $session->public_id,
            'customer' => $session->customer?->shopperDisplayName(),
            'customer_gender' => $session->customer?->gender?->value,
            'amount' => $session->cartTotalAmount(),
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
