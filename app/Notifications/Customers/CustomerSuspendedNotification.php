<?php

declare(strict_types=1);

namespace App\Notifications\Customers;

use App\Enums\Customers\CustomerSuspensionReason;
use App\Models\Customer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Alerts Tayser risk when a bank suspends a customer for a hold on the account or suspected fraud
 * (B-3.3: some reasons notify Tayser). Queued after commit; no national ID or salary.
 */
class CustomerSuspendedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $customerPublicId,
        public readonly string $customerName,
        public readonly string $bankName,
        public readonly CustomerSuspensionReason $reason,
    ) {
        $this->afterCommit();
    }

    public static function about(Customer $customer, string $bankName, CustomerSuspensionReason $reason): self
    {
        return new self($customer->public_id, $customer->name, $bankName, $reason);
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{customer: array{public_id: string, name: string}, bank: string, reason: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'customer' => ['public_id' => $this->customerPublicId, 'name' => $this->customerName],
            'bank' => $this->bankName,
            'reason' => $this->reason->value,
        ];
    }
}
