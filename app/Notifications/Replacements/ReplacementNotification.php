<?php

declare(strict_types=1);

namespace App\Notifications\Replacements;

use App\Enums\Replacements\ReplacementNotice;
use App\Models\ReplacementRequest;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * An in-app notice to merchant staff about a replacement request (a new one with its deadline, escalated to Tayser,
 * disputed, arbitrated). It carries the public id, the reference and the masked customer name only. Queued after the
 * transaction commits.
 */
class ReplacementNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<string, int|string|null>  $subject
     */
    public function __construct(
        public readonly ReplacementNotice $notice,
        public readonly array $subject,
        public readonly CarbonImmutable $occurredAt,
    ) {
        $this->afterCommit();
    }

    /**
     * Needs the request's customer loaded.
     */
    public static function about(ReplacementNotice $notice, ReplacementRequest $request): self
    {
        return new self($notice, [
            'replacement' => $request->public_id,
            'reference' => $request->reference,
            'customer' => $request->customer->shopperDisplayName(),
            'customer_gender' => $request->customer->gender?->value,
            'respond_by' => $request->respond_by->toIso8601String(),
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
