<?php

declare(strict_types=1);

use App\Actions\TayserShare\BuildMerchantShareStatement;
use App\Enums\Identity\TayserRole;
use App\Models\Merchant;
use App\Models\MerchantPayment;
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
    config(['app.demo_password' => 'demo-password-2026']);
    Notification::fake();
});

it('seeds الريادة\'s October of rules.md §5, an overdue store and November as upcoming, idempotently', function (): void {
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
        ->and($october->total()->format())->toBe('9,600.00 د.ل')
        ->and($october->paid()->format())->toBe('6,000.00 د.ل')
        ->and($october->remaining()->format())->toBe('3,600.00 د.ل')
        ->and($upcoming === null || $upcoming->status instanceof Upcoming)->toBeTrue()
        ->and($statement->due()->format())->toBe('9,600.00 د.ل')
        ->and($statement->remaining()->format())->toBe('3,600.00 د.ل')
        ->and($september->reference)->toBe('INV-TS-2026-09-0001')
        ->and($september->status)->toBeInstanceOf(Overdue::class)
        ->and($september->total()->format())->toBe('1,240.00 د.ل')
        ->and($september->reminder_count)->toBe(1)
        ->and(TayserInvoice::query()->where('created_at', '>', now())->exists())->toBeFalse()
        ->and(MerchantPayment::query()->where('created_at', '>', now())->exists())->toBeFalse()
        ->and(MerchantPayment::query()->unapplied()->count())->toBe(1)
        ->and(Carbon::getTestNow())->toBe($clock); // the replay's fixed clock is put back
});
