<?php

declare(strict_types=1);

namespace App\Support\Sms;

use Propaganistas\LaravelPhone\PhoneNumber;

/**
 * Sends a text message to a phone number. A provider adapter replaces the log driver once
 * one is chosen (ADR 0001 §9).
 */
interface SmsGateway
{
    public function send(PhoneNumber $to, string $message): void;
}
