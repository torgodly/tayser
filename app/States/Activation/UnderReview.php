<?php

declare(strict_types=1);

namespace App\States\Activation;

/**
 * An officer holds the request and decides it.
 */
final class UnderReview extends ActivationStatus
{
    public static string $name = 'under_review';
}
