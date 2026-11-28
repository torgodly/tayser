<?php

declare(strict_types=1);

namespace App\States\Activation;

/**
 * Rejected with a written reason sent to the customer; a manager may reopen it within 7 days.
 */
final class Rejected extends ActivationStatus
{
    public static string $name = 'rejected';
}
