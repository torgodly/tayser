<?php

declare(strict_types=1);

namespace App\Notifications\Activation;

use App\Enums\Activation\ActivationAlert;
use App\Models\ActivationRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Tells bank staff that an activation request needs them: assigned, a document arrived or
 * expired, the customer answered, or the 24-hour deadline passed. Queued after commit; it carries
 * no national ID or salary.
 */
class ActivationRequestNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly ActivationAlert $alert,
        public readonly string $requestPublicId,
        public readonly string $reference,
        public readonly string $customerName,
    ) {
        $this->afterCommit();
    }

    public static function about(ActivationAlert $alert, ActivationRequest $request): self
    {
        return new self($alert, $request->public_id, $request->reference, $request->customer->name);
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{alert: string, activation_request: array{public_id: string, reference: string}, customer_name: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'alert' => $this->alert->value,
            'activation_request' => ['public_id' => $this->requestPublicId, 'reference' => $this->reference],
            'customer_name' => $this->customerName,
        ];
    }
}
