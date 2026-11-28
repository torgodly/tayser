<?php

declare(strict_types=1);

namespace App\Actions\Governance;

use App\Data\Governance\AuditRecord;
use App\Enums\Governance\AuditEvent;
use App\Enums\Governance\SensitiveField;
use App\Models\SensitiveReveal;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Opens a 5-minute window in which one user sees one masked field of one record, with a
 * required reason, written to the audit log (ADR 0003 §4). Merchants can never reveal.
 */
class RevealSensitiveField
{
    use AsAction;

    public function handle(User $actor, Model $subject, SensitiveField $field, string $reason): SensitiveReveal
    {
        $permission = $actor->portal()->revealPermission();

        if (! $actor->isActive() || $permission === null || ! $actor->hasPermissionTo($permission)) {
            throw new AuthorizationException;
        }

        return DB::transaction(function () use ($actor, $subject, $field, $reason): SensitiveReveal {
            $reveal = new SensitiveReveal([
                'field' => $field,
                'reason' => $reason,
                'expires_at' => now()->addSeconds(SensitiveReveal::LIFETIME_SECONDS),
            ]);
            $reveal->subject()->associate($subject);
            $reveal->user()->associate($actor)->save();

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::SensitiveFieldRevealed,
                actor: $actor,
                organization: $actor->organization,
                subject: $subject,
                reason: $reason,
                after: ['field' => $field->value, 'expires_at' => $reveal->expires_at->toIso8601String()],
            ));

            return $reveal;
        });
    }
}
