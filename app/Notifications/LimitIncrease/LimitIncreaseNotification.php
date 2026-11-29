<?php

declare(strict_types=1);

namespace App\Notifications\LimitIncrease;

use App\Enums\LimitIncrease\LimitIncreaseAlert;
use App\Models\LimitIncreaseRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Tells merchant or bank staff about a limit-increase request: it reached the bank, needs the
 * manager, passed the bank's deadline, or was decided. Queued after commit. The amount is the
 * increase only (never the customer's limit, ratio or salary), and the next allowed date follows a
 * rejection (GS4-07).
 */
class LimitIncreaseNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly LimitIncreaseAlert $alert,
        public readonly string $requestPublicId,
        public readonly string $reference,
        public readonly string $customerName,
        public readonly ?int $increaseAmount,
        public readonly ?string $nextAllowedAt,
    ) {
        $this->afterCommit();
    }

    public static function about(LimitIncreaseAlert $alert, LimitIncreaseRequest $request): self
    {
        return new self(
            $alert,
            $request->public_id,
            $request->reference,
            $request->customer->name,
            $request->approved_amount ?? $request->requested_amount,
            $request->next_allowed_at?->toIso8601String(),
        );
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{alert: string, limit_increase_request: array{public_id: string, reference: string}, customer_name: string, increase_amount: int|null, next_allowed_at: string|null}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'alert' => $this->alert->value,
            'limit_increase_request' => ['public_id' => $this->requestPublicId, 'reference' => $this->reference],
            'customer_name' => $this->customerName,
            'increase_amount' => $this->increaseAmount,
            'next_allowed_at' => $this->nextAllowedAt,
        ];
    }
}
