<?php

declare(strict_types=1);

namespace App\States\Activation;

/**
 * The customer is active with a monthly capacity computed from the bank's salary.
 */
final class Activated extends ActivationStatus
{
    public static string $name = 'activated';
}
