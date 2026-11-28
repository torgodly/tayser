<?php

declare(strict_types=1);

namespace App\States\Activation;

/**
 * Sent by the customer and matched against the bank's file; no officer has it yet (B-2.0 «جديد»).
 */
final class Submitted extends ActivationStatus
{
    public static string $name = 'submitted';
}
