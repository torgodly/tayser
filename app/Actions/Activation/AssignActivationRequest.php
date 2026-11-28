<?php

declare(strict_types=1);

namespace App\Actions\Activation;

use App\Enums\Activation\ActivationAlert;
use App\Enums\Activation\ActivationRefusalReason;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\Permissions\BankPermission;
use App\Exceptions\Activation\ActivationRefused;
use App\Models\ActivationRequest;
use App\Models\User;
use App\Notifications\Activation\ActivationRequestNotification;
use App\States\Activation\Submitted;
use App\States\Activation\UnderReview;
use App\Support\Activation\ActivationAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Puts an open request in an officer's hands. Without an officer the actor claims it for
 * themselves, which only works while nobody holds it (B2-08); the manager may assign or reassign
 * any open request to an activation officer of the bank (B-2.0 «توزيع الطلبات», escalations).
 */
class AssignActivationRequest
{
    use AsAction;

    public function handle(User $actor, ActivationRequest $request, ?User $officer = null): ActivationRequest
    {
        $claiming = $officer === null;
        Gate::forUser($actor)->authorize($claiming ? 'claim' : 'assign', $request);
        $officer ??= $actor;

        if (! $officer->isActive() || ! $officer->belongsToOrganization($request->bank) || ! $officer->hasPermissionTo(BankPermission::ActivationsReview)) {
            throw new ActivationRefused(ActivationRefusalReason::OfficerNotEligible);
        }

        return DB::transaction(function () use ($actor, $request, $officer, $claiming): ActivationRequest {
            $locked = ActivationRequest::query()->with('bank', 'customer')->lockForUpdate()->findOrFail($request->id);
            $this->ensureAssignable($locked, $actor, $claiming);

            if ($locked->isAssignedTo($officer)) {
                return $locked;
            }

            $from = $locked->status->getValue();
            $locked->assignedTo()->associate($officer)->forceFill(['assigned_at' => now()]);
            $locked->status instanceof Submitted ? $locked->status->transitionTo(UnderReview::class) : $locked->save();

            ActivationAudit::record(AuditEvent::ActivationAssigned, $actor, $locked, $from, after: ['assigned_to' => $officer->public_id]);

            if (! $officer->is($actor)) {
                $officer->notify(ActivationRequestNotification::about(ActivationAlert::Assigned, $locked));
            }

            return $locked;
        });
    }

    private function ensureAssignable(ActivationRequest $request, User $actor, bool $claiming): void
    {
        if (! $request->status->isOpen()) {
            throw new ActivationRefused(ActivationRefusalReason::WrongStep);
        }

        if ($claiming && $request->assigned_to_id !== null && ! $request->isAssignedTo($actor)) {
            throw new ActivationRefused(ActivationRefusalReason::AssignedToColleague);
        }
    }
}
