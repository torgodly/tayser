<?php

declare(strict_types=1);

namespace App\Actions\Identity;

use App\Actions\Governance\RecordAuditEntry;
use App\Data\Governance\AuditRecord;
use App\Data\Identity\IssuedInvitation;
use App\Data\Identity\StaffInvitation;
use App\Enums\Governance\AuditEvent;
use App\Enums\Identity\UserStatus;
use App\Exceptions\Identity\InvitationNotAllowed;
use App\Models\Bank;
use App\Models\Invitation;
use App\Models\Merchant;
use App\Models\TayserOrganization;
use App\Models\User;
use App\Support\Sms\SmsGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * Creates the invited staff user in an organization and a single-use link valid 7 days, audits it
 * and texts the link after commit (staff join by invitation only, ADR 0003 §5). Callers decide who
 * may invite whom: InviteUser for staff inviting colleagues, and the approval of a store application
 * for the store's owner, invited by the Tayser reviewer.
 */
class IssueStaffInvitation
{
    use AsAction;

    public const int LIFETIME_DAYS = 7;

    public function __construct(private readonly SmsGateway $sms) {}

    public function handle(Merchant|Bank|TayserOrganization $organization, StaffInvitation $data, User $invitedBy, string $locale): IssuedInvitation
    {
        $token = Str::random(48);

        $invitation = DB::transaction(function () use ($organization, $data, $invitedBy, $locale, $token): Invitation {
            $invitee = $this->invitee($organization, $data, $locale);
            $invitee->invitations()->whereNull('accepted_at')->update(['expires_at' => now()]);

            $invitation = new Invitation([
                'role' => $data->role->roleName(),
                'phone' => $data->phone,
                'token_hash' => Invitation::hashToken($token),
                'expires_at' => now()->addDays(self::LIFETIME_DAYS),
            ]);
            $invitation->organization()->associate($organization);
            $invitation->branch()->associate($data->branch);
            $invitation->user()->associate($invitee);
            $invitation->invitedBy()->associate($invitedBy)->save();

            RecordAuditEntry::run(new AuditRecord(
                event: AuditEvent::UserInvited,
                actor: $invitedBy,
                organization: $organization,
                subject: $invitee,
                after: ['role' => $data->role->roleName(), 'branch' => $data->branch?->public_id],
            ));

            return $invitation;
        });

        DB::afterCommit(fn () => $this->sms->send($data->phone, __('identity.sms.invitation', [
            'organization' => $organization->displayName(),
            'url' => route($organization->portal()->route('invitations.show'), ['token' => $token]),
            'days' => self::LIFETIME_DAYS,
        ], $locale)));

        return new IssuedInvitation($invitation, $token);
    }

    /**
     * The invited user: new, or the same still-invited user when an invitation is re-sent.
     */
    private function invitee(Merchant|Bank|TayserOrganization $organization, StaffInvitation $data, string $locale): User
    {
        $existing = User::query()->where('phone', $data->phone->formatE164())->lockForUpdate()->first();

        if ($existing !== null && ($existing->status !== UserStatus::Invited || ! $existing->belongsToOrganization($organization))) {
            throw InvitationNotAllowed::phoneTaken();
        }

        $invitee = $existing ?? (new User(['phone' => $data->phone]))->forceFill(['status' => UserStatus::Invited]);
        $invitee->fill(['name' => $data->name, 'locale' => $locale]);
        $invitee->organization()->associate($organization);
        $invitee->branch()->associate($data->branch)->save();

        return $invitee;
    }
}
