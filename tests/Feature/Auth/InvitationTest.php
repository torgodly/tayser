<?php

declare(strict_types=1);

use App\Actions\Identity\SyncPermissionCatalogue;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\UserStatus;
use App\Models\Bank;
use App\Models\Invitation;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => SyncPermissionCatalogue::run());

function bankInvitation(string $token, array $attributes = []): Invitation
{
    $bank = Bank::factory()->create(['name' => 'مصرف الجمهورية']);
    $invitee = User::factory()->invited()->memberOf($bank)->create(['phone' => '+218921234567']);

    return Invitation::factory()->withToken($token)->create([
        'organization_type' => 'bank',
        'organization_id' => $bank->id,
        'user_id' => $invitee->id,
        'invited_by_id' => User::factory()->memberOf($bank)->create()->id,
        'role' => BankRole::ActivationOfficer->roleName(),
        ...$attributes,
    ]);
}

it('shows who invites, the role, the masked number and the expiry, never the token hash', function (): void {
    bankInvitation('valid-token');

    $this->get(route('bank.invitations.show', 'valid-token'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('bank/auth/accept-invitation')
            ->where('token', 'valid-token')
            ->where('invitation.organization', 'مصرف الجمهورية')
            ->where('invitation.role', 'bank.activation_officer')
            ->where('invitation.phone', '092 ••• 4567')
            ->has('invitation.expires_at')
            ->missing('invitation.token_hash'));
});

it('shows the unavailable state for expired and used invitations', function (string $state, string $reason): void {
    bankInvitation('old-token', [$state => now()->subMinute()]);

    $this->get(route('bank.invitations.show', 'old-token'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('bank/auth/invitation-unavailable')
            ->where('reason', $reason));
})->with([['expires_at', 'expired'], ['accepted_at', 'accepted']]);

it('answers 404 for unknown tokens and for another portal\'s invitation', function (): void {
    bankInvitation('bank-token');

    $this->get(route('bank.invitations.show', 'nope'))->assertNotFound();
    $this->get(route('merchant.invitations.show', 'bank-token'))->assertNotFound();
});

it('activates the account and sends the new member to sign in', function (): void {
    $invitation = bankInvitation('valid-token');

    $this->post(route('bank.invitations.accept', 'valid-token'), ['password' => 'joining-password', 'password_confirmation' => 'joining-password'])
        ->assertRedirect(route('bank.login'))
        ->assertSessionHas('status', 'invitation_accepted');

    expect($invitation->user->refresh()->status)->toBe(UserStatus::Active)
        ->and($invitation->user->staffRole())->toBe(BankRole::ActivationOfficer);
});

it('validates the password and refuses a used or expired link', function (): void {
    bankInvitation('valid-token');

    $this->post(route('bank.invitations.accept', 'valid-token'), ['password' => 'joining-password', 'password_confirmation' => 'other'])
        ->assertSessionHasErrors('password');

    $this->post(route('bank.invitations.accept', 'valid-token'), ['password' => 'joining-password', 'password_confirmation' => 'joining-password']);
    $this->post(route('bank.invitations.accept', 'valid-token'), ['password' => 'joining-password', 'password_confirmation' => 'joining-password'])
        ->assertSessionHasErrors(['token' => __('identity.invitation.unavailable')]);
});
