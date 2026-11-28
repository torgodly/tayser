<?php

declare(strict_types=1);

namespace App\Notifications\Identity;

use App\Enums\Identity\SecurityEvent;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Tells an organization's administrators about a security event on a staff account
 * (new-device sign-in, lockout, password reset). Queued after the transaction commits.
 */
class SecurityEventNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly SecurityEvent $event,
        public readonly string $userPublicId,
        public readonly string $userName,
        public readonly CarbonImmutable $occurredAt,
    ) {
        $this->afterCommit();
    }

    public static function about(SecurityEvent $event, User $user): self
    {
        return new self($event, $user->public_id, $user->name, CarbonImmutable::now());
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{event: string, user: array{public_id: string, name: string}, occurred_at: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'event' => $this->event->value,
            'user' => ['public_id' => $this->userPublicId, 'name' => $this->userName],
            'occurred_at' => $this->occurredAt->toIso8601String(),
        ];
    }
}
