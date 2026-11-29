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

    /**
     * A one-time status flashed with the error when the refusal has its own screen (the locked
     * account, MW-0.1 «الحساب مقفول»); null when the field error alone says it.
     */
    public function status(): ?string
    {
        return null;
    }
}
