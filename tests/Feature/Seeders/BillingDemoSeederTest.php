<?php

declare(strict_types=1);

use App\Actions\TayserShare\BuildMerchantShareStatement;
use App\Enums\Identity\TayserRole;
use App\Models\Merchant;
use App\Models\MerchantPayment;
use App\Models\ShareAccrual;
use App\Models\TayserInvoice;
use App\Models\User;
use App\States\Billing\Issued;
use App\States\Billing\Overdue;
use App\States\Billing\Upcoming;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-29 10:00', 'Africa/Tripoli')); // the demo is anchored to Figma's dates (October–November 2026)
    config(['app.demo_password' => 'demo-password-2026']);
    Notification::fake();
});

it('seeds الريادة\'s October of rules.md §5 from real transfers and cash sales, an overdue store and November as upcoming, idempotently', function (): void {
    $clock = Carbon::getTestNow();
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $riyada = Merchant::query()->where('trade_name', 'الريادة للإلكترونيات')->sole();
    $october = $riyada->tayserInvoices()->whereDate('period_start', '2026-10-01')->sole();
    $upcoming = $riyada->tayserInvoices()->whereDate('period_start', '2026-11-01')->first();
    $september = Merchant::query()->where('trade_name', 'دار الأناقة')->sole()->tayserInvoices()->sole();
    $finance = User::query()->holdingStaffRole([TayserRole::Finance])->firstOrFail();
    $statement = BuildMerchantShareStatement::run($finance, $riyada, CarbonImmutable::parse('2026-10-01', 'Africa/Tripoli'), CarbonImmutable::parse('2026-11-10', 'Africa/Tripoli'));

    expect(TayserInvoice::query()->billed()->count())->toBe(2)
        ->and($october->reference)->toBe('INV-TS-2026-10-0001')
        ->and($october->issued_on->toDateString())->toBe('2026-11-01')
        ->and($october->status)->toBeInstanceOf(Issued::class)
        ->and($october->installment_base_amount)->toBe(46_800_000)
        ->and($october->installment_share_amount)->toBe(7_800_000)
        ->and($october->cash_base_amount)->toBe(19_800_000)
        ->and($october->cash_share_amount)->toBe(1_800_000)
        ->and($october->accruals()->pluck('source_type')->unique()->sort()->values()->all())->toBe(['installment', 'order']) // genuine sources only
        ->and(ShareAccrual::query()->where('source_type', 'branch')->exists())->toBeFalse()
        ->and($october->total()->format())->toBe('9,600.00 د.ل')
        ->and($october->paid()->format())->toBe('6,000.00 د.ل')
        ->and($october->remaining()->format())->toBe('3,600.00 د.ل')
        ->and($upcoming?->status)->toBeInstanceOf(Upcoming::class)
        ->and($upcoming?->installment_share_amount)->toBe(7_800_000) // the October deductions, transferred on 1 November
        ->and($statement->due()->format())->toBe('9,600.00 د.ل')
        ->and($statement->remaining()->format())->toBe('3,600.00 د.ل')
        ->and($september->reference)->toBe('INV-TS-2026-09-0001')
        ->and($september->status)->toBeInstanceOf(Overdue::class)
        ->and($september->total()->format())->toBe('1,200.00 د.ل')
        ->and($september->reminder_count)->toBe(1)
        ->and(TayserInvoice::query()->where('created_at', '>', now())->exists())->toBeFalse()
        ->and(MerchantPayment::query()->where('created_at', '>', now())->exists())->toBeFalse()
        ->and(MerchantPayment::query()->unapplied()->count())->toBe(1)
        ->and(Carbon::getTestNow())->toEqual($clock); // the replay's fixed clock is put back
});
