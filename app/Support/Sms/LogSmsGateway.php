<?php

declare(strict_types=1);

namespace App\Support\Sms;

use Illuminate\Support\Facades\Log;
use Propaganistas\LaravelPhone\PhoneNumber;
use RuntimeException;

/**
 * Development SMS driver: writes messages, codes included, to the `sms` log channel.
 * It refuses to run in production, where codes must never reach a log.
 */
final readonly class LogSmsGateway implements SmsGateway
{
    public function __construct(private bool $isProduction) {}

    public function send(PhoneNumber $to, string $message): void
    {
        if ($this->isProduction) {
            throw new RuntimeException('The log SMS driver cannot be used in production; configure an SMS provider.');
        }

        Log::channel('sms')->info($message, ['to' => $to->formatE164()]);
    }
}
