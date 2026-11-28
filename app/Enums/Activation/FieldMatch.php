<?php

declare(strict_types=1);

namespace App\Enums\Activation;

/**
 * The result of comparing one field with the bank's file.
 */
enum FieldMatch: string
{
    case Match = 'match';
    case Mismatch = 'mismatch';
    case Missing = 'missing';

    public function label(): string
    {
        return __('activation.enums.field_match.'.$this->value);
    }
}
