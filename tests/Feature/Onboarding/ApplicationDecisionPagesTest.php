<?php

declare(strict_types=1);

use App\Actions\Organizations\ApproveMerchantApplication;
use App\Models\MerchantApplication;
use App\States\Organizations\Activated;
use App\States\Organizations\Draft;
use App\States\Organizations\Submitted;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Onboarding;

it('texts the submission code from the review and submits with the consents', function (): void {
    $application = MerchantApplication::factory()->completed()->create();

    applicantSession($this, $application)
        ->post(route('merchant.application.send-code'))
        ->assertRedirect(route('merchant.application.confirm'));

    $this->get(route('merchant.application.confirm'))->assertInertia(fn (Assert $page): Assert => $page
        ->component('merchant/onboarding/confirm')
        ->where('consents', ['terms', 'data_processing', 'account_verification']));

    $this->post(route('merchant.application.submit'), [
        'consents' => ['terms', 'data_processing', 'account_verification'],
        'code' => lastSmsCode($application->owner_phone),
    ])->assertRedirect(route('merchant.application.status'));

    expect($application->refresh()->status)->toBeInstanceOf(Submitted::class);

    $this->get(route('merchant.application.status'))->assertInertia(fn (Assert $page): Assert => $page
        ->component('merchant/onboarding/status')
        ->where('application.status', 'submitted')
        ->whereType('application.review_due_at', 'string'));
});

it('refuses to submit without every consent', function (): void {
    $application = MerchantApplication::factory()->completed()->create();
    applicantSession($this, $application)->post(route('merchant.application.send-code'));

    $this->post(route('merchant.application.submit'), ['consents' => ['terms'], 'code' => lastSmsCode($application->owner_phone)])
        ->assertSessionHasErrors('onboarding');

    expect($application->refresh()->status)->toBeInstanceOf(Draft::class);
});

it('keeps an unfinished application away from the confirmation', function (): void {
    $application = MerchantApplication::factory()->create();

    applicantSession($this, $application)
        ->post(route('merchant.application.send-code'))
        ->assertRedirect(route('merchant.application.step', 'commercial-register'));
});

it('shows the missing items and the rejection reason', function (string $state, string $expected): void {
    $application = MerchantApplication::factory()->{$state}()->create();

    applicantSession($this, $application)
        ->get(route('merchant.application'))
        ->assertRedirect(route('merchant.application.status'));

    $this->get(route('merchant.application.status'))->assertInertia(fn (Assert $page): Assert => $page
        ->where('application.status', $expected)
        ->etc());
})->with([['missingInfo', 'missing_info'], ['rejected', 'rejected'], ['submitted', 'submitted']]);

it('lists what is missing, with the note', function (): void {
    $application = MerchantApplication::factory()->missingInfo()->create();

    applicantSession($this, $application)->get(route('merchant.application.status'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('application.missing_items.0.document', 'lease')
            ->where('application.missing_items.0.note', 'عقد إيجار ساري')
            ->where('application.missing_items.0.provided', false));
});

it('reopens a rejected application with its data', function (): void {
    $application = MerchantApplication::factory()->rejected()->create();

    applicantSession($this, $application)
        ->post(route('merchant.application.reapply'))
        ->assertRedirect(route('merchant.application.step', 'commercial-register'));

    expect($application->refresh()->status)->toBeInstanceOf(Draft::class)
        ->and($application->commercial_register)->not->toBeNull();
});

it('shows the agreement after approval and activates the store with the code', function (): void {
    $application = MerchantApplication::factory()->submitted()->create();
    ApproveMerchantApplication::run(Onboarding::operations(), $application, 2000);

    applicantSession($this, $application->refresh())
        ->get(route('merchant.application'))
        ->assertRedirect(route('merchant.application.agreement'));

    $this->get(route('merchant.application.agreement'))->assertInertia(fn (Assert $page): Assert => $page
        ->component('merchant/onboarding/agreement')
        ->where('terms.rate_bps', 2000)
        ->where('terms.example_customer_price', 4_500_000)
        ->where('terms.example_share', 62_500)
        ->where('agreement_read', false)
        ->where('code_sent', false));

    // The code is sent only once the agreement was opened (QA MW0-5).
    $this->from(route('merchant.application.agreement'))->post(route('merchant.application.agreement.code'))
        ->assertRedirect(route('merchant.application.agreement'))
        ->assertSessionHasErrors(['agreement' => __('organizations.onboarding.agreement_unread')]);
    expect(sms()->sent())->toHaveCount(2);

    $this->get(route('merchant.application.agreement.document'))->assertInertia(fn (Assert $page): Assert => $page
        ->component('merchant/onboarding/agreement-document')
        ->where('terms.rate_bps', 2000)
        ->where('cr_number', $application->cr_number)
        ->where('legal_name', Onboarding::LEGAL_NAME));
    $this->get(route('merchant.application.agreement'))->assertInertia(fn (Assert $page): Assert => $page->where('agreement_read', true));

    $this->post(route('merchant.application.agreement.code'))->assertRedirect(route('merchant.application.agreement'));
    $this->post(route('merchant.application.agreement.accept'), ['code' => lastSmsCode($application->owner_phone)])
        ->assertRedirect(route('merchant.application.status'));

    expect($application->refresh()->status)->toBeInstanceOf(Activated::class);
});

it('keeps the agreement page for approved applications only', function (): void {
    applicantSession($this, MerchantApplication::factory()->submitted()->create())
        ->get(route('merchant.application.agreement'))
        ->assertRedirect(route('merchant.application'));
});
