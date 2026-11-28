<?php

declare(strict_types=1);

namespace App\States\Activation;

/**
 * The officer asked for a document; the customer has 5 days to upload it (GS2-05).
 */
final class AwaitingDocument extends ActivationStatus
{
    public static string $name = 'awaiting_document';
}
