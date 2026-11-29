<?php

declare(strict_types=1);

use App\Data\Organizations\CommercialRegisterReading;
use App\Enums\Organizations\BankStatus;
use App\Models\Bank;
use App\Models\Merchant;
use App\Models\MerchantApplication;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Onboarding;

beforeEach(function (): void {
    $this->application = MerchantApplication::factory()->create();
});

function registerInput(string $number = 'TR-60127'): array
{
    return ['cr_number' => $number, 'legal_name' => Onboarding::LEGAL_NAME, 'activity' => 'إلكترونيات', 'city' => 'طرابلس', 'expires_on' => now()->addYear()->toDateString()];
}

it('renders each step page with the application, never forward of the first unfinished step', function (): void {
    applicantSession($this, $this->application)
        ->get(route('merchant.application.step', 'commercial-register'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('merchant/onboarding/steps/commercial-register')
            ->where('application.public_id', $this->application->public_id)
            ->where('application.status', 'draft')
            ->where('reading', null)
            ->where('refusal', null)
            ->missing('application.id'));

    applicantSession($this, $this->application)
        ->get(route('merchant.application.step', 'branches'))
        ->assertRedirect(route('merchant.application.step', 'commercial-register'));
});

it('saves the register and moves to step 2', function (): void {
    applicantSession($this, $this->application)
        ->post(route('merchant.application.commercial-register'), registerInput())
        ->assertRedirect(route('merchant.application.step', 'business'));

    expect($this->application->refresh()->cr_number)->toBe('TR-60127');
});

it('validates the register fields at the boundary', function (): void {
    applicantSession($this, $this->application)
        ->post(route('merchant.application.commercial-register'), [...registerInput(), 'cr_number' => 'bad number!'])
        ->assertSessionHasErrors('cr_number');
});

it('shows «السجل مسجّل مسبقاً» for a register linked to a store', function (): void {
    Merchant::factory()->create(['cr_number' => 'TR-60127']);

    applicantSession($this, $this->application)
        ->post(route('merchant.application.commercial-register'), registerInput())
        ->assertRedirect(route('merchant.application.step', 'commercial-register'))
        ->assertSessionHas('status', 'cr_already_registered')
        ->assertSessionHas('onboarding_refusal', ['reason' => 'cr_already_registered', 'cr_number' => 'TR-60127']);
});

it('reads the register photo and returns the proposals to confirm', function (): void {
    Onboarding::fakeReader(new CommercialRegisterReading('TR-77001', Onboarding::LEGAL_NAME));

    applicantSession($this, $this->application)
        ->post(route('merchant.application.commercial-register.scan'), ['file' => Onboarding::image()])
        ->assertRedirect(route('merchant.application.step', 'commercial-register'))
        ->assertSessionHas('status', 'document_read')
        ->assertSessionHas('onboarding_reading', ['cr_number' => 'TR-77001', 'legal_name' => Onboarding::LEGAL_NAME]);
});

it('stops at an expired passport («الجواز منتهي الصلاحية»)', function (): void {
    $application = MerchantApplication::factory()->completed()->create(['passport' => null]);

    applicantSession($this, $application)
        ->post(route('merchant.application.owner-passport'), [
            'full_name' => 'عبد الرحمن الريادي', 'passport_number' => 'LY1234567', 'nationality' => 'LBY',
            'birth_date' => '1985-03-01', 'expires_on' => now()->subMonth()->toDateString(),
        ])
        ->assertSessionHas('status', 'passport_expired');

    expect($application->refresh()->passport)->toBeNull();
});

it('saves the branch list', function (): void {
    $application = MerchantApplication::factory()->completed()->create(['branches' => null]);

    applicantSession($this, $application)
        ->post(route('merchant.application.branches'), ['branches' => [['name' => 'فرع قرجي', 'address' => 'شارع قرجي', 'city' => 'طرابلس']]])
        ->assertRedirect(route('merchant.application.step', 'documents'));

    expect($application->refresh()->branches)->toHaveCount(1);
});

it('uploads a document of step 5', function (): void {
    applicantSession($this, $this->application)
        ->from(route('merchant.application.step', 'commercial-register'))
        ->post(route('merchant.application.documents.upload', 'lease'), ['file' => Onboarding::pdf()])
        ->assertSessionHas('status', 'document_uploaded');

    expect($this->application->refresh()->getMedia('lease'))->toHaveCount(1);
});

it('saves the transfer account and says it is being checked; a different holder is refused', function (): void {
    $application = MerchantApplication::factory()->completed()->create(['transfer_iban' => null]);
    $bank = Bank::factory()->create(['status' => BankStatus::Active]);
    $input = ['bank' => $bank->public_id, 'iban' => Onboarding::iban('7'), 'holder_name' => 'محمد علي الريادي'];

    applicantSession($this, $application)
        ->post(route('merchant.application.transfer-account'), $input)
        ->assertSessionHas('status', 'holder_mismatch');

    applicantSession($this, $application)
        ->post(route('merchant.application.transfer-account'), [...$input, 'holder_name' => Onboarding::LEGAL_NAME])
        ->assertRedirect(route('merchant.application.step', 'transfer-account'))
        ->assertSessionHas('status', 'account_checking');

    expect($application->refresh()->transfer_iban)->toBe(Onboarding::iban('7'));
});

it('lists partner banks on step 6', function (): void {
    $application = MerchantApplication::factory()->completed()->create();

    applicantSession($this, $application)
        ->get(route('merchant.application.step', 'transfer-account'))
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('merchant/onboarding/steps/transfer-account')
            ->has('banks.0.public_id')
            ->missing('banks.0.id'));
});

it('saves the sales settings and moves to the review', function (): void {
    $application = MerchantApplication::factory()->completed()->create(['sales_settings' => null]);

    applicantSession($this, $application)
        ->post(route('merchant.application.sales-settings'), [
            'acceptance_mode' => 'auto', 'response_hours' => 24, 'plan_months' => ['3', '12'], 'offers_pickup' => '1',
        ])
        ->assertRedirect(route('merchant.application.step', 'review'));

    expect($application->refresh()->sales_settings)->toMatchArray(['acceptance_mode' => 'auto', 'plan_months' => [3, 12], 'offers_delivery' => false]);
});

it('never lets an applicant edit another phone\'s application', function (): void {
    $other = MerchantApplication::factory()->create();

    applicantSession($this, $this->application)
        ->post(route('merchant.application.commercial-register'), registerInput());

    expect($other->refresh()->cr_number)->toBeNull();
});
