<?php

declare(strict_types=1);

namespace App\Support\Sms;

use Propaganistas\LaravelPhone\PhoneNumber;

/**
 * Test SMS driver: keeps messages in memory, like the `array` mail driver.
 */
final class ArraySmsGateway implements SmsGateway
{
    /** @var list<array{to: string, message: string}> */
    private array $sent = [];

    public function send(PhoneNumber $to, string $message): void
    {
        $this->sent[] = ['to' => $to->formatE164(), 'message' => $message];
    }

    /**
     * @return list<array{to: string, message: string}>
     */
    public function sent(): array
    {
        return $this->sent;
    }

    public function lastMessageTo(string $e164): ?string
    {
        $messages = array_filter($this->sent, fn (array $sms): bool => $sms['to'] === $e164);

        return $messages === [] ? null : end($messages)['message'];
    }
}
