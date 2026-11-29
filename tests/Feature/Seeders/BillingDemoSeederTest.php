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
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    config(['app.demo_password' => 'demo-password-2026']);
    Notification::fake();
});

it('seeds الريادة\'s November of rules.md §5 and an overdue store, idempotently', function (): void {
    $clock = Carbon::getTestNow();
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $riyada = Merchant::query()->where('trade_name', 'الريادة للإلكترونيات')->sole();
    $november = $riyada->tayserInvoices()->sole();
    $october = Merchant::query()->where('trade_name', 'دار الأناقة')->sole()->tayserInvoices()->sole();
    $finance = User::query()->holdingStaffRole([TayserRole::Finance])->firstOrFail();
    $statement = BuildMerchantShareStatement::run($finance, $riyada, CarbonImmutable::parse('2026-11-01', 'Africa/Tripoli'), CarbonImmutable::parse('2026-12-10', 'Africa/Tripoli'));

    expect(TayserInvoice::query()->count())->toBe(2)
        ->and($november->reference)->toBe('INV-TS-2026-11-0001')
        ->and($november->status)->toBeInstanceOf(Issued::class)
        ->and($november->total()->format())->toBe('9,600.00 د.ل')
        ->and($november->paid()->format())->toBe('6,000.00 د.ل')
        ->and($november->remaining()->format())->toBe('3,600.00 د.ل')
        ->and($statement->due()->format())->toBe('9,600.00 د.ل')
        ->and($statement->remaining()->format())->toBe('3,600.00 د.ل')
        ->and($october->status)->toBeInstanceOf(Overdue::class)
        ->and($october->total()->format())->toBe('1,240.00 د.ل')
        ->and($october->reminder_count)->toBe(1)
        ->and(MerchantPayment::query()->unapplied()->count())->toBe(1)
        ->and(Carbon::getTestNow())->toBe($clock); // the replay's fixed clock is put back
});
