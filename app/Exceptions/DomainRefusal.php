<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * An expected business refusal with a translated, user-safe message. Rendered centrally in
 * bootstrap/app.php as a validation error on `field()` (422 for JSON).
 */
abstract class DomainRefusal extends RuntimeException
{
    abstract public function userMessage(): string;

    public function field(): string
    {
        return 'general';
    }
}
