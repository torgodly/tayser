<?php

declare(strict_types=1);

namespace App\Notifications\Organizations;

use App\Enums\Organizations\OnboardingAlert;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Tells staff about onboarding work and store changes: a new application, an account to verify or
 * confirm, the outcome of an account change, a suspension or a rate change. Queued after commit;
 * the subject carries public ids and names only, never an IBAN or passport data.
 */
class OnboardingNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<string, int|string|null>  $subject
     */
    public function __construct(public readonly OnboardingAlert $alert, public readonly array $subject)
    {
        $this->afterCommit();
    }

    /**
     * @param  array<string, int|string|null>  $subject
     */
    public static function about(OnboardingAlert $alert, array $subject): self
    {
        return new self($alert, $subject);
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
