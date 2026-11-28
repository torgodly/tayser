<?php

declare(strict_types=1);

namespace App\Notifications\Catalog;

use App\Enums\Catalog\CatalogNotice;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * An in-app notice to a merchant's product team (a product hidden by Tayser, a category made
 * cash-only, a bundle stopped, an import finished). Queued after the transaction commits.
 */
class CatalogNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<string, int|string|null>  $subject  public ids, names and reasons only
     */
    public function __construct(
        public readonly CatalogNotice $notice,
        public readonly array $subject,
        public readonly CarbonImmutable $occurredAt,
    ) {
        $this->afterCommit();
    }

    /**
     * @param  array<string, int|string|null>  $subject
     */
    public static function about(CatalogNotice $notice, array $subject): self
    {
        return new self($notice, $subject, CarbonImmutable::now());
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
