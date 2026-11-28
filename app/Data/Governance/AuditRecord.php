<?php

declare(strict_types=1);

namespace App\Data\Governance;

use App\Enums\Governance\AuditEvent;
use App\Models\Contracts\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * What one audit entry records: who, what, on which record, why, and the values before and after.
 */
final readonly class AuditRecord
{
    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public function __construct(
        public AuditEvent $event,
        public ?User $actor,
        public (Organization&Model)|null $organization,
        public ?Model $subject = null,
        public ?string $reason = null,
        public array $before = [],
        public array $after = [],
    ) {}
}
