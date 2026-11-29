<?php

declare(strict_types=1);

namespace App\Notifications\Billing;

use App\Enums\Billing\BillingAlert;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Tells staff about Tayser's share: owners about invoices, reminders, payments, auto-debit and
 * installment selling; Tayser finance about payments to verify or match and stores to suspend.
 * Queued after commit; the subject carries public ids, references and amounts only.
 */
class BillingNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<string, int|string|null>  $subject
     */
    public function __construct(public readonly BillingAlert $alert, public readonly array $subject)
    {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{alert: string, subject: array<string, int|string|null>}
     */
    public function toArray(object $notifiable): array
    {
        return ['alert' => $this->alert->value, 'subject' => $this->subject];
    }
}
