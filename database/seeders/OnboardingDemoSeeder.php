<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Identity\AcceptInvitation;
use App\Actions\Organizations\ApproveMerchantApplication;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\TayserRole;
use App\Enums\Organizations\ApplicationConsent;
use App\Enums\Organizations\ApplicationDocumentType;
use App\Enums\Organizations\ApplicationRejectionReason;
use App\Enums\Organizations\ApplicationStep;
use App\Models\AccountChangeRequest;
use App\Models\Bank;
use App\Models\Invitation;
use App\Models\Merchant;
use App\Models\MerchantApplication;
use App\Models\TransferAccount;
use App\Models\User;
use App\States\Organizations\Activated;
use App\States\Organizations\Draft;
use App\States\Organizations\MerchantApplicationStatus;
use App\States\Organizations\MissingInfo;
use App\States\Organizations\Rejected;
use App\States\Organizations\Submitted;
use App\States\Transfers\BankConfirming;
use App\Support\Organizations\ReviewDeadline;
use App\Support\Transfers\Iban;
use Illuminate\Database\Seeder;

/**
 * Local demo onboarding: confirmed transfer accounts for the demo stores (الريادة ••• 5678 at مصرف
 * الجمهورية), an account change of دار الأناقة waiting for the bank (B-6.2 «بانتظار تأكيدك»), and
 * store applications in every state, the approved one through the real approval. Idempotent.
 */
class OnboardingDemoSeeder extends Seeder
{
    /** The applicants, realistic Libyan names (MW4 QA 3: never «مالك <store>»), one per store by its name. */
    private const array OWNERS = ['عبد الرزاق الشتيوي', 'منى الصويعي', 'إبراهيم القرقني', 'خديجة الغناي', 'يوسف المريمي', 'سعاد الكوني'];

    private Bank $bank;

    private User $operations;

    private User $officer;

    public function run(): void
    {
        $this->bank = Bank::query()->where('code', 'JMH')->firstOrFail();
        $this->operations = User::query()->where('organization_type', 'tayser')->holdingStaffRole([TayserRole::Operations])->firstOrFail();
        $this->officer = $this->bank->users()->holdingStaffRole([BankRole::CollectionOfficer])->firstOrFail();

        $riyada = Merchant::query()->where('trade_name', 'الريادة للإلكترونيات')->firstOrFail();
        $anaqa = Merchant::query()->where('trade_name', 'دار الأناقة')->firstOrFail();
        $this->confirmedAccount($riyada, '002001000000000045678');
        $current = $this->confirmedAccount($anaqa, '002001000000000030193');
        $this->changeAtBank($anaqa, $current, '002001000000000018820');
        $this->applications();
    }

    private function confirmedAccount(Merchant $merchant, string $basic): TransferAccount
    {
        $existing = $merchant->transferAccounts()->first();

        if ($existing !== null) {
            return $existing;
        }

        $account = (new TransferAccount(['holder_name' => $merchant->legal_name]))->setIban(Iban::fromBasicAccount($basic));
        $account->forceFill(['is_active' => true, 'tayser_verified_at' => now()->subMonths(8), 'bank_confirmed_at' => now()->subMonths(8)]);
        $account->merchant()->associate($merchant)->bank()->associate($this->bank);
        $account->tayserVerifiedBy()->associate($this->operations)->bankConfirmedBy()->associate($this->officer)->save();

        return $account;
    }

    private function changeAtBank(Merchant $merchant, TransferAccount $current, string $basic): void
    {
        if ($merchant->accountChangeRequests()->exists()) {
            return;
        }

        $account = (new TransferAccount(['holder_name' => $merchant->legal_name]))->setIban(Iban::fromBasicAccount($basic));
        $account->forceFill(['tayser_verified_at' => now()->subHours(3)])->tayserVerifiedBy()->associate($this->operations);
        $account->merchant()->associate($merchant)->bank()->associate($this->bank)->save();

        $request = new AccountChangeRequest;
        $request->forceFill(['status' => BankConfirming::class, 'owner_confirmed_at' => now()->subDay()]);
        $request->merchant()->associate($merchant)->account()->associate($account)->previousAccount()->associate($current);
        $request->bank()->associate($this->bank)->requestedBy()->associate($merchant->users()->first())->save();
    }

    private function applications(): void
    {
        $this->application('+218913000101', 'مكتبة المعرفة', 'شركة مكتبة المعرفة', 'TR-70101', Draft::class, ApplicationStep::OwnerPassport);
        $this->application('+218913000102', 'عالم الجوالات', 'شركة عالم الجوالات', 'TR-70102', Submitted::class);
        $this->application('+218913000103', 'بيت الأثاث', 'شركة بيت الأثاث', 'TR-70103', MissingInfo::class);
        $this->application('+218913000104', 'مطعم البحر', 'شركة مطعم البحر', 'TR-70104', Rejected::class);
        $approved = $this->application('+218913000105', 'صيدلية الشفاء', 'شركة صيدلية الشفاء', 'TR-70105', Submitted::class);

        if ($approved?->status instanceof Submitted) {
            ApproveMerchantApplication::run($this->operations, $approved, 2000);
            $this->acceptOwnerInvitation('+218913000105');
        }

        $riyada = Merchant::query()->where('trade_name', 'الريادة للإلكترونيات')->firstOrFail();
        $activated = $this->application('+218941000001', 'الريادة للإلكترونيات', 'شركة الريادة للإلكترونيات', 'TR-60127', Activated::class);
        $activated?->forceFill(['rate_bps' => 2000, 'reviewed_at' => now()->subMonths(8), 'activated_at' => now()->subMonths(8)])
            ->merchant()->associate($riyada)->save();
    }

    /**
     * The approved store's owner sets the demo password from their invitation, so the home of a store pending
     * activation (MW-1.0 «المتجر قيد التفعيل», its activation steps) can be signed into.
     */
    private function acceptOwnerInvitation(string $phone): void
    {
        $owner = User::query()->where('phone', $phone)->first();
        $invitation = $owner === null ? null : Invitation::query()->whereBelongsTo($owner)->whereNull('accepted_at')->latest('id')->first();
        $password = config('app.demo_password');

        if ($invitation !== null && is_string($password)) {
            AcceptInvitation::run($invitation, $password);
        }
    }

    /**
     * @param  class-string<MerchantApplicationStatus>  $status
     */
    private function application(string $phone, string $trade, string $legal, string $cr, string $status, ApplicationStep $upTo = ApplicationStep::Review): ?MerchantApplication
    {
        if (MerchantApplication::query()->where('owner_phone', $phone)->exists()) {
            return null;
        }

        $application = new MerchantApplication(['owner_phone' => $phone, 'locale' => 'ar']);
        $application->forceFill([...$this->steps($trade, $legal, $cr, $upTo), ...$this->decision($status)])->save();
        $application->transferBank()->associate($upTo === ApplicationStep::Review ? $this->bank : null)->save();

        foreach ($upTo === ApplicationStep::Review ? [ApplicationDocumentType::CommercialRegister, ApplicationDocumentType::OwnerPassport] : [] as $type) {
            $application->addMediaFromString("%PDF-1.4\n%demo\n")->usingFileName(str()->ulid()->toBase32().'.pdf')->toMediaCollection($type->collection());
        }

        return $application;
    }

    /**
     * @return array<string, mixed>
     */
    private function steps(string $trade, string $legal, string $cr, ApplicationStep $upTo): array
    {
        $complete = $upTo === ApplicationStep::Review;
        $owner = self::OWNERS[crc32($trade) % count(self::OWNERS)];

        return [
            'step' => $upTo, 'cr_number' => $cr, 'owner_name' => $owner,
            'commercial_register' => ['cr_number' => $cr, 'expires_on' => now()->addYear()->toDateString(), 'tax_number' => null, 'owner_name' => $owner, 'legal_name' => $legal],
            'business' => ['trade_name' => $trade, 'trade_name_en' => 'Demo Store '.substr($cr, 3), 'category' => 'تجارة عامة', 'city' => 'طرابلس', 'store_phone' => '+218213348812', 'description' => null],
            'passport' => $complete ? ['full_name' => $owner, 'passport_number' => 'LY'.substr($cr, 3), 'nationality' => 'LBY', 'birth_date' => '1984-05-12', 'expires_on' => now()->addYears(4)->toDateString()] : null,
            'branches' => $complete ? [['name' => 'الفرع الرئيسي', 'address' => 'شارع عمر المختار', 'city' => 'طرابلس']] : null,
            'transfer_iban' => $complete ? Iban::fromBasicAccount('0020010000000'.substr($cr, 3).'000') : null,
            'transfer_holder_name' => $complete ? $legal : null,
            'sales_settings' => $complete ? ['acceptance_mode' => 'manual', 'response_hours' => 24, 'plan_months' => [3, 6, 12], 'offers_pickup' => true, 'offers_delivery' => true] : null,
        ];
    }

    /**
     * @param  class-string<MerchantApplicationStatus>  $status
     * @return array<string, mixed>
     */
    private function decision(string $status): array
    {
        $submitted = $status === Draft::class ? null : now()->subDay();

        return [
            'status' => $status,
            'expires_at' => $status === Draft::class ? now()->addDays(MerchantApplication::DRAFT_LIFETIME_DAYS) : null,
            'submitted_at' => $submitted,
            'review_due_at' => $submitted === null ? null : ReviewDeadline::after($submitted),
            'consents' => $submitted === null ? null : array_map(fn (ApplicationConsent $consent): string => $consent->value, ApplicationConsent::cases()),
            'missing_items' => $status === MissingInfo::class ? [['document' => ApplicationDocumentType::Lease->value, 'note' => 'عقد إيجار ساري للمحل', 'provided_at' => null]] : null,
            'rejection_reason' => $status === Rejected::class ? ApplicationRejectionReason::ActivityNotAllowed : null,
            'reviewed_by_id' => in_array($status, [MissingInfo::class, Rejected::class], true) ? $this->operations->id : null,
            'reviewed_at' => in_array($status, [MissingInfo::class, Rejected::class], true) ? now()->subHours(5) : null,
        ];
    }
}
