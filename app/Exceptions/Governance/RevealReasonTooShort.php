<?php

declare(strict_types=1);

namespace App\Exceptions\Governance;

use App\Exceptions\DomainRefusal;

/**
 * Revealing a masked value needs a real reason (ADR 0003 §4).
 */
final class RevealReasonTooShort extends DomainRefusal
{
    public function __construct(public readonly int $minimum)
    {
        parent::__construct(self::class);
    }

    public function userMessage(): string
    {
        return __('governance.reveal.reason_too_short', ['minimum' => $this->minimum]);
    }

    public function field(): string
    {
        return 'reason';
    }
}
