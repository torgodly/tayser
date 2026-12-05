<?php

declare(strict_types=1);

namespace App\Enums\Replacements;

/**
 * Text messages a customer receives about a replacement request. Messages live in `lang/{ar,en}/replacements.php`
 * under `sms.<value>`.
 */
enum ReplacementMessage: string
{
    case Received = 'received';
    case AcceptedForInspection = 'accepted_for_inspection';
    case Rejected = 'rejected';
    case ReplacementReady = 'replacement_ready';
    case NoReplacementYet = 'no_replacement_yet';
    case Replaced = 'replaced';
    case Escalated = 'escalated';
    case DisputeReceived = 'dispute_received';
    case Arbitrated = 'arbitrated';

    /**
     * @param  array<string, string>  $replace
     */
    public function text(array $replace = []): string
    {
        return (string) __('replacements.sms.'.$this->value, $replace);
    }
}
