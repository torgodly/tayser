<?php

declare(strict_types=1);

namespace App\Exceptions\Activation;

use App\Enums\Activation\ActivationRefusalReason;
use App\Exceptions\DomainRefusal;

/**
 * An activation step the rules refuse, with a stable reason code the customer or officer can act on
 * (GS2-06: name mismatch, joint account, bank not a partner, ...).
 */
final class ActivationRefused extends DomainRefusal
{
    public function __construct(public readonly ActivationRefusalReason $reason)
    {
        parent::__construct($reason->value);
    }

    public function code(): string
    {
        return $this->reason->value;
    }

    public function userMessage(): string
    {
        return $this->reason->message();
    }

    public function field(): string
    {
        return 'activation';
    }
}
