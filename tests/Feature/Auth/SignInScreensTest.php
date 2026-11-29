<?php

declare(strict_types=1);

use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Models\Bank;
use App\Models\Invitation;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('flashes «الحساب مقفول» with the lock so the sign-in page shows its screen', function (): void {
    $member = staffMember(MerchantRole::Seller);

    foreach (range(1, 4) as $attempt) {
        $this->post(route('merchant.login.store'), ['phone' => $member->phone->formatE164(), 'password' => 'wrong-one'])
            ->assertSessionMissing('status');
    }

    $this->from(route('merchant.login'))
        ->post(route('merchant.login.store'), ['phone' => $member->phone->formatE164(), 'password' => 'wrong-one'])
        ->assertRedirect(route('merchant.login'))
        ->assertSessionHas('status', 'account_locked')
        ->assertSessionHasErrors('phone');

    $this->get(route('merchant.login'))->assertInertia(fn (Assert $page): Assert => $page
        ->component('merchant/auth/login')
        ->where('flash.status', 'account_locked'));
});

it('shares the support phone for «تواصل مع الدعم», null until configured', function (): void {
    config(['services.support.phone' => null]);

    $this->get(route('bank.login'))->assertInertia(fn (Assert $page): Assert => $page->where('support_phone', null));

    config(['services.support.phone' => '0213334455']);

    $this->get(route('admin.login'))->assertInertia(fn (Assert $page): Assert => $page->where('support_phone', '0213334455'));
});

it('names who sent the invitation, by name and role', function (): void {
    $bank = Bank::factory()->create();
    $manager = staffMember(BankRole::Manager, $bank);
    $invitee = User::factory()->invited()->memberOf($bank)->create();
    Invitation::factory()->withToken('named-token')->create([
        'organization_type' => 'bank',
        'organization_id' => $bank->id,
        'user_id' => $invitee->id,
        'invited_by_id' => $manager->id,
        'role' => BankRole::CollectionOfficer->roleName(),
    ]);

    $this->get(route('bank.invitations.show', 'named-token'))->assertInertia(fn (Assert $page): Assert => $page
        ->where('invitation.inviter.name', $manager->name)
        ->where('invitation.inviter.role', 'bank.manager')
        ->missing('invitation.inviter.phone'));
});
