<?php

declare(strict_types=1);

namespace App\Notifications\Deductions;

use App\Enums\Deductions\CollectionAlert;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Tells merchant, bank or Tayser staff about collection (R4.5, GS7-04, GS7-05, GS8-01, GS8-02,
 * B-5.4). Queued after commit. The details are references, counts and amounts of the recipient's
 * own records; never a salary, a national ID or an account number.
 */
class CollectionNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<string, string|int|null>  $details
     */
    public function __construct(public readonly CollectionAlert $alert, public readonly array $details)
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
     * @return array<string, string|int|null>
     */
    public function toArray(object $notifiable): array
    {
        return ['alert' => $this->alert->value, ...$this->details];
    }
}
