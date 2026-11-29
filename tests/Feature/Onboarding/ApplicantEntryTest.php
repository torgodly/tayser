<?php

declare(strict_types=1);

use App\Enums\Identity\MerchantRole;
use App\Models\MerchantApplication;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('shows the owner phone step to guests', function (): void {
    $this->get(route('merchant.apply'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('merchant/onboarding/phone')
            ->where('registered_phone', null));
});

it('texts a code to a new number and asks for it', function (): void {
    $this->freezeTime();
    $this->post(route('merchant.apply.store'), ['phone' => '0913334455'])
        ->assertRedirect(route('merchant.apply.code'));

    expect(sms()->lastMessageTo('+218913334455'))->not->toBeNull();

    $this->get(route('merchant.apply.code'))->assertInertia(fn (Assert $page): Assert => $page
        ->component('merchant/onboarding/code')
        ->where('phone', '091 ••• 4455')
        ->where('resend_in', 45));
});

it('sends a number linked to an account to sign in instead', function (): void {
    $owner = staffMember(MerchantRole::Owner);

    $this->post(route('merchant.apply.store'), ['phone' => $owner->phone->formatE164()])
        ->assertRedirect(route('merchant.apply'))
        ->assertSessionHas('status', 'phone_registered');

    $this->get(route('merchant.apply'))->assertInertia(fn (Assert $page): Assert => $page
        ->where('flash.status', 'phone_registered')
        ->whereType('registered_phone', 'string'));
});

it('starts a draft once the code proves the phone, and goes to step 1', function (): void {
    $this->post(route('merchant.apply.store'), ['phone' => '0913334455']);

    $this->post(route('merchant.apply.code.verify'), ['code' => lastSmsCode('+218913334455')])
        ->assertRedirect(route('merchant.application'));

    expect(MerchantApplication::query()->where('owner_phone', '+218913334455')->exists())->toBeTrue();

    $this->get(route('merchant.application'))
        ->assertRedirect(route('merchant.application.step', 'commercial-register'));
});

it('refuses a wrong code with the attempts left', function (): void {
    $this->post(route('merchant.apply.store'), ['phone' => '0913334455']);
    $wrong = lastSmsCode('+218913334455') === '000000' ? '111111' : '000000';

    $this->from(route('merchant.apply.code'))
        ->post(route('merchant.apply.code.verify'), ['code' => $wrong])
        ->assertRedirect(route('merchant.apply.code'))
        ->assertSessionHasErrors('code');
});

it('sends a browser without a verified phone back to step 0.1', function (string $name, array $parameters): void {
    $this->get(route($name, $parameters))->assertRedirect(route('merchant.apply'));
})->with([
    'code' => ['merchant.apply.code', []],
    'landing' => ['merchant.application', []],
    'status' => ['merchant.application.status', []],
    'step' => ['merchant.application.step', ['step' => 'business']],
    'agreement' => ['merchant.application.agreement', []],
]);

it('keeps staff sessions out of the applicant flow', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('merchant.apply'))->assertRedirect();
    $this->actingAs($user)->get(route('merchant.application'))->assertRedirect();
});

it('offers to continue a draft with progress («استكمال الطلب»)', function (): void {
    $application = MerchantApplication::factory()->completed()->create();
    $application->forceFill(['sales_settings' => null])->save();

    applicantSession($this, $application)
        ->get(route('merchant.application'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('merchant/onboarding/resume')
            ->where('application.resume_step', 7)
            ->where('application.completed_steps', 6)
            ->missing('application.id')
            ->missing('application.transfer_iban')
            ->where('application.transfer_account.iban_masked', fn (string $masked): bool => str_starts_with($masked, '••• ')));
});
