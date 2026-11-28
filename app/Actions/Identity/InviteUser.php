<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Actions\Governance\RecordAuditEntry;
use App\Contracts\StaffRole;
use App\Data\Governance\AuditRecord;
use App\Data\Identity\IssuedInvitation;
use App\Data\Identity\StaffInvitation;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\Portal;
use App\Enums\Identity\UserStatus;
use App\Exceptions\Identity\InvitationNotAllowed;
use App\Models\Invitation;
use App\Models\User;
use App\Support\Sms\SmsGateway;
use BackedEnum;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Invites a staff member into the inviter's organization: creates the invited user and a
 * single-use link valid 7 days, and texts the link (staff join by invitation only, ADR 0003 §5).
 */
class InviteUser
{
    use AsAction;

    public const int LIFETIME_DAYS = 7;

    public function __construct(private readonly SmsGateway $sms) {}

    public function handle(User $inviter, StaffInvitation $data): IssuedInvitation
    {
        Gate::forUser($inviter)->authorize('invite', User::class);
        $this->ensureWithinReach($inviter, $data);

        $token = Str::random(48);

        $invitation = DB::transaction(function () use ($inviter, $data, $token): Invitation {
            $invitee = $this->invitee($inviter, $data);
            $invitee->invitations()->whereNull('accepted_at')->update(['expires_at' => now()]);

            $invitation = new Invitation([
                'role' => $data->role->roleName(),
                'phone' => $data->phone,
                'token_hash' => Invitation::hashToken($token),
                'expires_at' => now()->addDays(self::LIFETIME_DAYS),
            ]);
            $invitation->organization()->associate($inviter->organization);
            $invitation->branch()->associate($data->branch);
            $invitation->user()->associate($invitee);
            $invitation->invitedBy()->associate($inviter)->save();

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::UserInvited,
                actor: $inviter,
                organization: $inviter->organization,
                subject: $invitee,
                after: ['role' => $data->role->roleName(), 'branch' => $data->branch?->public_id],
            ));

            return $invitation;
        });

        $this->text($inviter, $data, $token);

        return new IssuedInvitation($invitation, $token);
    }

    private function ensureWithinReach(User $inviter, StaffInvitation $data): void
    {
        if (! $this->mayGrant($inviter->staffRole(), $data->role)) {
            throw InvitationNotAllowed::roleOutOfReach();
        }

        $needsBranch = $inviter->portal() === Portal::Merchant && $data->role !== MerchantRole::Owner;

        if ($needsBranch && $data->branch === null) {
            throw InvitationNotAllowed::branchRequired();
        }

        $branchAllowed = $data->branch === null
            || ($needsBranch && $data->branch->merchant_id === $inviter->organization_id
                && ($inviter->branch_id === null || $inviter->branch_id === $data->branch->id));

        if (! $branchAllowed) {
            throw InvitationNotAllowed::branchOutOfReach();
        }
    }

    /**
     * The inviter's role must list the role as invitable, and may never hand out a permission
     * it does not hold itself (no escalation past maker-checker).
     */
    private function mayGrant(?StaffRole $inviterRole, StaffRole $invited): bool
    {
        if ($inviterRole === null || ! in_array($invited, $inviterRole->invitableRoles(), true)) {
            return false;
        }

        return array_diff(
            array_map(fn (BackedEnum $permission): string|int => $permission->value, $invited->permissions()),
            array_map(fn (BackedEnum $permission): string|int => $permission->value, $inviterRole->permissions()),
        ) === [];
    }

    /**
     * The invited user: new, or the same still-invited user when an invitation is re-sent.
     */
    private function invitee(User $inviter, StaffInvitation $data): User
    {
        $existing = User::query()->where('phone', $data->phone->formatE164())->lockForUpdate()->first();

        if ($existing !== null && ($existing->status !== UserStatus::Invited || ! $existing->belongsToOrganization($inviter->organization))) {
            throw InvitationNotAllowed::phoneTaken();
        }

        $invitee = $existing ?? (new User(['phone' => $data->phone]))->forceFill(['status' => UserStatus::Invited]);
        $invitee->fill(['name' => $data->name, 'locale' => $inviter->locale]);
        $invitee->organization()->associate($inviter->organization);
        $invitee->branch()->associate($data->branch)->save();

        return $invitee;
    }

    private function text(User $inviter, StaffInvitation $data, string $token): void
    {
        DB::afterCommit(fn () => $this->sms->send($data->phone, __('identity.sms.invitation', [
            'organization' => $inviter->organization->displayName(),
            'url' => route($inviter->portal()->route('invitations.show'), ['token' => $token]),
            'days' => self::LIFETIME_DAYS,
        ], $inviter->preferredLocale())));
    }
}
