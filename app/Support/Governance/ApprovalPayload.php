<?php

declare(strict_types=1);

namespace App\Support\Governance;

use App\Enums\Governance\ApprovalType;

/**
 * The typed change an approval request proposes; stored as JSON on the request.
 */
interface ApprovalPayload
{
    public function type(): ApprovalType;

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array;

    /**
     * @param  array<string, mixed>  $stored
     */
    public static function fromArray(array $stored): static;
}
