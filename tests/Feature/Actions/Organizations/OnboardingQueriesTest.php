<?php

declare(strict_types=1);

use App\Actions\Organizations\ExpireMerchantApplicationDrafts;
use App\Actions\Organizations\ListMerchantApplications;
use App\Actions\Organizations\ListMerchants;
use App\Actions\Organizations\PurgeStaleMerchantApplications;
use App\Actions\Organizations\ShowMerchantApplication;
use App\Data\Organizations\ApplicationQueueCriteria;
use App\Data\Organizations\MerchantListCriteria;
use App\Enums\Identity\BankRole;
use App\Enums\Identity\MerchantRole;
use App\Enums\Identity\TayserRole;
use App\Enums\Organizations\ApplicationDocumentType;
use App\Enums\Organizations\MerchantStatus;
use App\Models\AccountChangeRequest;
use App\Models\Merchant;
use App\Models\MerchantApplication;
use App\Models\TransferAccount;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->operations = staffMember(TayserRole::Operations);
});

it('shows an empty queue when no application waits', function (): void {
    MerchantApplication::factory()->create();

    expect(ListMerchantApplications::run($this->operations)->total())->toBe(0);
});

it('lists applications waiting for review or for the applicant, closest answer deadline first (A-3.0)', function (): void {
    $later = MerchantApplication::factory()->submitted()->create(['review_due_at' => now()->addDays(2)]);
    $sooner = MerchantApplication::factory()->submitted()->create(['review_due_at' => now()->addHours(5)]);
    $missing = MerchantApplication::factory()->missingInfo()->create(['review_due_at' => now()->addDay()]);
    MerchantApplication::factory()->rejected()->create();

    $page = ListMerchantApplications::run($this->operations);

    expect(collect($page->items())->map->id->all())->toBe([$sooner->id, $missing->id, $later->id])
        ->and(ListMerchantApplications::run($this->operations, new ApplicationQueueCriteria(['rejected']))->total())->toBe(1)
        ->and(ListMerchantApplications::run($this->operations, new ApplicationQueueCriteria(search: strtolower((string) $later->cr_number)))->items()[0]->is($later))->toBeTrue()
        ->and(fn () => new ApplicationQueueCriteria(['draft']))->toThrow(InvalidArgumentException::class);
});

it('loads a queue page in a fixed number of queries', function (): void {
    MerchantApplication::factory()->count(2)->submitted()->create();
    $touch = fn () => collect(ListMerchantApplications::run($this->operations)->items())
        ->each(fn (MerchantApplication $a) => [$a->transferBank?->name, $a->reviewedBy?->name, $a->hasDocument(ApplicationDocumentType::CommercialRegister)]);

    $touch();
    DB::enableQueryLog();
    $touch();
    $baseline = count(DB::getQueryLog());
    MerchantApplication::factory()->count(5)->submitted()->create();
    DB::flushQueryLog();
    $touch();

    expect(count(DB::getQueryLog()))->toBe($baseline);
});

it('keeps applications from merchants and banks, and lets finance only look', function (): void {
    $application = MerchantApplication::factory()->submitted()->create();

    expect(fn () => ListMerchantApplications::run(staffMember(MerchantRole::Owner)))->toThrow(AuthorizationException::class)
        ->and(fn () => ShowMerchantApplication::run(staffMember(BankRole::Manager), $application))->toThrow(fn (AuthorizationException $denied) => expect($denied->status())->toBe(404))
        ->and(ShowMerchantApplication::run(staffMember(TayserRole::Finance), $application)->relationLoaded('media'))->toBeTrue();
});

it('shows the reviewer the four D8 fields with the application', function (): void {
    $shown = ShowMerchantApplication::run($this->operations, MerchantApplication::factory()->submitted()->create())->toArray();

    expect($shown['commercial_register'])->toMatchArray(['tax_number' => '30012456789', 'owner_name' => 'عبد الرحمن الريادي'])
        ->and($shown['business'])->toMatchArray(['trade_name_en' => 'Al Riyada Electronics', 'store_phone' => '+218213348812']);
});

it('lists merchants with status, rate, branches, owner and transfer account, and the KPI strip (A3-01)', function (): void {
    $active = Merchant::factory()->create(['trade_name' => 'الريادة', 'rate_bps' => 2000, 'city' => 'طرابلس']);
    Merchant::factory()->create(['trade_name' => 'دار الأناقة', 'rate_bps' => 1500, 'city' => 'بنغازي']);
    Merchant::factory()->suspended()->create(['trade_name' => 'محل موقوف']);
    TransferAccount::factory()->usable()->create(['merchant_id' => $active->id]);
    AccountChangeRequest::factory()->atTayser()->create(['merchant_id' => $active->id]);
    staffMember(MerchantRole::Owner, $active);
    MerchantApplication::factory()->submitted()->create();

    $directory = ListMerchants::run($this->operations);
    $row = collect($directory->merchants->items())->firstWhere('id', $active->id);

    expect($directory->activeCount)->toBe(2)
        ->and($directory->suspendedCount)->toBe(1)
        ->and($directory->applicationsWaiting)->toBe(1)
        ->and($directory->averageActiveRateBps)->toBe(1750)
        ->and($row->activeTransferAccount->maskedIban())->toStartWith('••• ')
        ->and($row->account_change_pending)->toBeTrue()
        ->and($row->users)->toHaveCount(1)
        ->and(ListMerchants::run($this->operations, new MerchantListCriteria(status: MerchantStatus::Suspended))->merchants->total())->toBe(1)
        ->and(ListMerchants::run($this->operations, new MerchantListCriteria(city: 'بنغازي'))->merchants->total())->toBe(1)
        ->and(fn () => ListMerchants::run(staffMember(BankRole::Manager)))->toThrow(AuthorizationException::class);
});

it('loads a merchant page in a fixed number of queries', function (): void {
    $touch = fn () => collect(ListMerchants::run($this->operations)->merchants->items())
        ->each(fn (Merchant $m) => [$m->activeTransferAccount?->bank->name, $m->users->first()?->name, $m->branches_count]);
    Merchant::factory()->count(2)->has(TransferAccount::factory()->usable())->create();

    $touch();
    DB::enableQueryLog();
    $touch();
    $baseline = count(DB::getQueryLog());
    Merchant::factory()->count(4)->has(TransferAccount::factory()->usable())->create();
    DB::flushQueryLog();
    $touch();

    expect(count(DB::getQueryLog()))->toBe($baseline);
});

it('deletes drafts not saved for 30 days with their documents, once (MW-0.4)', function (): void {
    $stale = MerchantApplication::factory()->completed()->create(['expires_at' => now()->subMinute()]);
    $fresh = MerchantApplication::factory()->create();
    $submitted = MerchantApplication::factory()->submitted()->create(['expires_at' => now()->subDay()]);

    expect(ExpireMerchantApplicationDrafts::run())->toBe(1)
        ->and(ExpireMerchantApplicationDrafts::run())->toBe(0)
        ->and(MerchantApplication::query()->whereKey($stale->id)->exists())->toBeFalse()
        ->and(DB::table('media')->where('model_id', $stale->id)->where('model_type', 'merchant_application')->count())->toBe(0)
        ->and($fresh->refresh()->exists)->toBeTrue()
        ->and($submitted->refresh()->exists)->toBeTrue();
});

it('deletes applications left in missing information or rejected for 90 days, with their documents, once (L6)', function (): void {
    $this->freezeSecond();
    $missing = MerchantApplication::factory()->completed()->missingInfo()->create();
    $rejected = MerchantApplication::factory()->completed()->rejected()->create();
    $recent = MerchantApplication::factory()->rejected()->create();
    $submitted = MerchantApplication::factory()->submitted()->create();
    MerchantApplication::query()->whereKey([$missing->id, $rejected->id, $submitted->id])->update(['updated_at' => now()->subDays(90)]);
    MerchantApplication::query()->whereKey($recent->id)->update(['updated_at' => now()->subDays(89)]);

    expect(DB::table('media')->whereIn('model_id', [$missing->id, $rejected->id])->where('model_type', 'merchant_application')->count())->toBeGreaterThan(0)
        ->and(PurgeStaleMerchantApplications::run())->toBe(2)
        ->and(PurgeStaleMerchantApplications::run())->toBe(0)
        ->and(MerchantApplication::query()->whereKey([$missing->id, $rejected->id])->exists())->toBeFalse()
        ->and(DB::table('media')->whereIn('model_id', [$missing->id, $rejected->id])->where('model_type', 'merchant_application')->count())->toBe(0)
        ->and($recent->refresh()->exists)->toBeTrue()
        ->and($submitted->refresh()->exists)->toBeTrue();
});
