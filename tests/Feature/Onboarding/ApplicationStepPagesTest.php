<?php

declare(strict_types=1);

use App\Data\Organizations\CommercialRegisterReading;
use App\Enums\Organizations\ApplicationStep;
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
    return ['cr_number' => $number, 'expires_on' => now()->addYear()->toDateString(), 'tax_number' => '', 'owner_name' => 'عبد الرحمن الريادي', 'legal_name' => Onboarding::LEGAL_NAME];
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

it('validates the register fields at the boundary, in Arabic with Arabic field names (QA MW0-2)', function (): void {
    applicantSession($this, $this->application)->withHeader('Accept-Language', 'ar')
        ->post(route('merchant.application.commercial-register'), [...registerInput(), 'cr_number' => 'bad number!', 'owner_name' => ''])
        ->assertSessionHasErrors([
            'cr_number' => __('validation.custom.cr_number.regex'),
            'owner_name' => 'حقل اسم المالك مطلوب.',
        ]);
});

it('saves step 2 with the English name and the store phone in E.164 (D8)', function (): void {
    $application = MerchantApplication::factory()->completed()->create(['business' => null]);
    $input = ['trade_name' => 'الريادة للإلكترونيات', 'trade_name_en' => 'Al Riyada Electronics', 'category' => 'إلكترونيات', 'city' => 'طرابلس', 'store_phone' => '021 334 8812'];

    applicantSession($this, $application)
        ->post(route('merchant.application.business'), $input)
        ->assertRedirect(route('merchant.application.step', 'owner-passport'));

    expect($application->refresh()->business)->toMatchArray(['trade_name_en' => 'Al Riyada Electronics', 'store_phone' => '+218213348812']);

    applicantSession($this, $application)->withHeader('Accept-Language', 'ar')
        ->post(route('merchant.application.business'), [...$input, 'trade_name_en' => 'الريادة', 'store_phone' => '1234'])
        ->assertSessionHasErrors([
            'trade_name_en' => __('validation.custom.trade_name_en.regex'),
            'store_phone' => __('validation.phone', ['attribute' => 'هاتف المتجر']),
        ]);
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

it('stops at an expired passport («الجواز منتهي الصلاحية») and keeps what was entered as the step draft', function (): void {
    $application = MerchantApplication::factory()->completed()->create(['passport' => null]);
    $expired = now()->subMonth()->toDateString();

    applicantSession($this, $application)
        ->post(route('merchant.application.owner-passport'), [
            'full_name' => 'عبد الرحمن الريادي', 'passport_number' => 'LY1234567', 'nationality' => 'LBY',
            'birth_date' => '1985-03-01', 'expires_on' => $expired,
        ])
        ->assertSessionHas('status', 'passport_expired');

    $application->refresh();

    expect($application->passport)->toMatchArray(['full_name' => 'عبد الرحمن الريادي', 'passport_number' => 'LY1234567', 'expires_on' => $expired])
        ->and($application->isStepComplete(ApplicationStep::OwnerPassport))->toBeFalse()
        ->and($application->resumeStep())->toBe(ApplicationStep::OwnerPassport)
        ->and($application->isReadyToSubmit())->toBeFalse();

    applicantSession($this, $application)->get(route('merchant.application.step', 'owner-passport'))
        ->assertInertia(fn (Assert $page) => $page->where('application.passport.passport_number', 'LY1234567')->where('application.passport_prefill', null));
});

it('prefills step 3 «الاسم الكامل» from the owner name of step 1', function (): void {
    $application = MerchantApplication::factory()->completed()->create(['passport' => null, 'owner_name' => 'عبد الرحمن الريادي']);

    applicantSession($this, $application)->get(route('merchant.application.step', 'owner-passport'))
        ->assertInertia(fn (Assert $page) => $page->where('application.passport', null)->where('application.passport_prefill.full_name', 'عبد الرحمن الريادي'));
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
        ->assertSessionHas('status', 'holder_mismatch')
        ->assertSessionHas('onboarding_refusal', fn (array $refusal): bool => $refusal['iban'] === Onboarding::iban('7') && $refusal['bank'] === $bank->public_id);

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

it('encrypts the steps\' history and clears it on every save, so browser Back reloads fresh data (QA MW0-10)', function (): void {
    $page = applicantSession($this, $this->application)
        ->get(route('merchant.application.step', 'commercial-register'))
        ->viewData('page');
    expect($page['encryptHistory'] ?? false)->toBeTrue()->and($page)->not->toHaveKey('clearHistory');

    $this->post(route('merchant.application.commercial-register'), registerInput())->assertSessionHas('inertia.clear_history', true);

    expect($this->get(route('merchant.application.step', 'business'))->viewData('page')['clearHistory'] ?? false)->toBeTrue();
});

it('lists the four drawn documents of step 5 and says which step a photo came from', function (): void {
    Onboarding::fakeReader(new CommercialRegisterReading('TR-77001', Onboarding::LEGAL_NAME));
    $application = MerchantApplication::factory()->completed()->create();
    applicantSession($this, $application)->post(route('merchant.application.commercial-register.scan'), ['file' => Onboarding::image()]);
    $this->post(route('merchant.application.documents.upload', 'trade_license'), ['file' => Onboarding::pdf()]);

    $this->get(route('merchant.application.step', 'documents'))->assertInertia(fn (Assert $page): Assert => $page
        ->where('application.documents', fn ($documents): bool => collect($documents)->map(fn (array $d): array => [$d['type'], $d['uploaded'], $d['from_step']])->all() === [
            ['commercial_register', true, 1], ['trade_license', true, null], ['tax_certificate', false, null], ['owner_passport', true, null],
        ])
        ->where('application.business.store_phone', '021 334 8812'));
});
