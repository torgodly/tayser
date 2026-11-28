<?php

declare(strict_types=1);

namespace App\Actions\Governance;

use App\Data\Governance\AuditRecord;
use App\Enums\Governance\AuditEvent;
use App\Enums\Governance\SensitiveField;
use App\Exceptions\Governance\RevealReasonTooShort;
use App\Models\Contracts\HasSensitiveFields;
use App\Models\SensitiveReveal;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Opens a 5-minute window in which one user sees one masked field of one record, with a
 * required reason of at least 10 characters, written to the audit log (ADR 0003 §4). Needs the
 * portal's reveal permission (merchants have none) and the subject's own consent hook.
 */
class RevealSensitiveField
{
    use AsAction;

    public const int MIN_REASON_LENGTH = 10;

    public function handle(User $actor, Model&HasSensitiveFields $subject, SensitiveField $field, string $reason): SensitiveReveal
    {
        $permission = $actor->portal()->revealPermission();
        $allowed = $actor->isActive() && $permission !== null && $actor->hasPermissionTo($permission)
            && $subject->allowsSensitiveRevealTo($actor, $field);

        if (! $allowed) {
            throw new AuthorizationException;
        }

        $reason = trim($reason);

        if (mb_strlen($reason) < self::MIN_REASON_LENGTH) {
            throw new RevealReasonTooShort(self::MIN_REASON_LENGTH);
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
