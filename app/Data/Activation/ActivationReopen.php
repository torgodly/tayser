<?php

declare(strict_types=1);

namespace App\Data\Activation;

use App\Enums\Governance\ApprovalType;
use App\Support\Governance\ApprovalPayload;

/**
 * A proposal to send a rejected activation request back to review (B-2.4); the request itself is
 * the approval's subject and the reason is the approval's reason.
 */
final readonly class ActivationReopen implements ApprovalPayload
{
    public function type(): ApprovalType
    {
        return ApprovalType::ActivationReopen;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [];
    }

    public static function fromArray(array $stored): static
    {
        return new self;
    }
}
